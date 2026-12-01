<?php
session_start();
require_once 'llamadaBD.php';

if (!isset($_SESSION['idUsuario'])) {
    echo json_encode(["estado" => "error", "mensaje" => "No hay sesion activa"]);
    exit;
}

$idMaster   = $_SESSION['idUsuario'];
$id_partida = $_POST['id_partida'];

try {
    // Verificar que es master
    $check = $pdo->prepare("SELECT tipo_jugador FROM jugador WHERE id_usuario = ? AND id_partida = ?");
    $check->execute([$idMaster, $id_partida]);
    $rol = $check->fetch(PDO::FETCH_ASSOC);
    if (!$rol || $rol['tipo_jugador'] != 'master') {
        echo json_encode(["estado" => "error", "mensaje" => "Solo el master puede pasar el turno"]);
        exit;
    }

    // Obtener orden de iniciativa
    $sqlIni = $pdo->prepare("SELECT * FROM iniciativa WHERE id_partida = ? ORDER BY resultado DESC, turno ASC");
    $sqlIni->execute([$id_partida]);
    $iniciativa = $sqlIni->fetchAll(PDO::FETCH_ASSOC);

    if (empty($iniciativa)) {
        echo json_encode(["estado" => "error", "mensaje" => "No hay orden de iniciativa"]);
        exit;
    }

    // Obtener turno actual
    $sqlPartida = $pdo->prepare("SELECT turno_actual FROM partidas WHERE id_partida = ?");
    $sqlPartida->execute([$id_partida]);
    $partida = $sqlPartida->fetch(PDO::FETCH_ASSOC);
    $turnoActual = $partida['turno_actual'];

    // Encontrar siguiente jugador (no enemigo) en la iniciativa
    $jugadores = array_filter($iniciativa, function($i) { return $i['es_enemigo'] == 0; });
    $jugadores = array_values($jugadores);

    if (empty($jugadores)) {
        echo json_encode(["estado" => "error", "mensaje" => "No hay jugadores en el combate"]);
        exit;
    }

    // Encontrar el indice actual
    $idxActual = -1;
    foreach ($jugadores as $i => $j) {
        if ($j['id_usuario'] == $turnoActual) {
            $idxActual = $i;
            break;
        }
    }

    // Pasar al siguiente
    $idxSiguiente = ($idxActual + 1) % count($jugadores);
    $siguienteJugador = $jugadores[$idxSiguiente];

    // Actualizar turno_actual
    $pdo->prepare("UPDATE partidas SET turno_actual = ? WHERE id_partida = ?")
        ->execute([$siguienteJugador['id_usuario'], $id_partida]);

    // Activar tirada de ataque para el jugador del turno
    $pdo->prepare("DELETE FROM tiradas_pendientes WHERE id_partida = ? AND tipo = 'ataque' AND realizada = 0")
        ->execute([$id_partida]);
    $pdo->prepare("INSERT INTO tiradas_pendientes (id_partida, id_usuario, tipo, dado, caracteristica, cd) VALUES (?, ?, 'ataque', 'd20', 'fuerza', 0)")
        ->execute([$id_partida, $siguienteJugador['id_usuario']]);

    // Mensaje en el chat
    $msg = "[COMBATE] Turno de " . $siguienteJugador['nombre'];
    $pdo->prepare("INSERT INTO mensajes (id_usuario, id_partida, mensaje, tipo) VALUES (?, ?, ?, 'sistema')")
        ->execute([$idMaster, $id_partida, $msg]);

    echo json_encode([
        "estado"  => "ok",
        "nombre"  => $siguienteJugador['nombre'],
        "id_usuario" => $siguienteJugador['id_usuario']
    ]);

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al pasar el turno"]);
}
?>
