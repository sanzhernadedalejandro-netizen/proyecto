<?php
session_start();
require_once 'llamadaBD.php';

if (!isset($_SESSION['idUsuario'])) {
    echo json_encode(["estado" => "error", "mensaje" => "No hay sesion activa"]);
    exit;
}

$idMaster        = $_SESSION['idUsuario'];
$id_partida      = $_POST['id_partida'];
$tipo            = $_POST['tipo'];           // iniciativa, evento
$dado            = $_POST['dado'];           // d4, d6, d8, d10, d12, d20, d100
$id_objetivo     = $_POST['id_objetivo'] ?? null; // null = todos
$cd              = $_POST['cd']           ?? null;
$caracteristica  = $_POST['caracteristica'] ?? null;

if (empty($id_partida) || empty($tipo) || empty($dado)) {
    echo json_encode(["estado" => "error", "mensaje" => "Faltan datos"]);
    exit;
}

try {
    // Comprobar que es master
    $check = $pdo->prepare("SELECT tipo_jugador FROM jugador WHERE id_usuario = ? AND id_partida = ?");
    $check->execute([$idMaster, $id_partida]);
    $master = $check->fetch(PDO::FETCH_ASSOC);

    if (!$master || $master['tipo_jugador'] != 'master') {
        echo json_encode(["estado" => "error", "mensaje" => "Solo el master puede activar tiradas"]);
        exit;
    }

    // Obtener jugadores a los que va dirigida la tirada
    if (!empty($id_objetivo) && $id_objetivo != "0") {
        $jugadores = [["id_usuario" => $id_objetivo]];
    } else {
        $sql = $pdo->prepare("SELECT id_usuario FROM jugador WHERE id_partida = ? AND tipo_jugador = 'jugador'");
        $sql->execute([$id_partida]);
        $jugadores = $sql->fetchAll(PDO::FETCH_ASSOC);
    }

    if (empty($jugadores)) {
        echo json_encode(["estado" => "error", "mensaje" => "No hay jugadores en la partida"]);
        exit;
    }

    // Eliminar tiradas pendientes anteriores del mismo tipo
    $pdo->prepare("DELETE FROM tiradas_pendientes WHERE id_partida = ? AND tipo = ? AND realizada = 0")
        ->execute([$id_partida, $tipo]);

    // Insertar tirada pendiente para cada jugador
    $ins = $pdo->prepare("INSERT INTO tiradas_pendientes (id_partida, id_usuario, tipo, dado, caracteristica, cd) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($jugadores as $jugador) {
        $ins->execute([$id_partida, $jugador['id_usuario'], $tipo, $dado, $caracteristica, $cd]);
    }

    // Actualizar estado de la partida
    $upd = $pdo->prepare("UPDATE partidas SET tirada_activa = ?, tirada_dado = ?, tirada_objetivo = ?, tirada_cd = ?, tirada_caracteristica = ? WHERE id_partida = ?");
    $upd->execute([$tipo, $dado, $id_objetivo, $cd, $caracteristica, $id_partida]);

    // Mensaje en el chat
    $textos = [
        'iniciativa' => "[COMBATE] COMBATE — Todos tiran iniciativa (" . $dado . ")",
        'ataque'     => "[COMBATE] Tirada de ataque (" . $dado . ")",
        'dano'       => "[DANO] Tirada de daño (" . $dado . ")",
        'evento'     => "[DADO] El master pide una tirada de " . ucfirst($caracteristica ?? "habilidad") . " (" . $dado . ")"
    ];

    $msg = $textos[$tipo] ?? "Tirada de " . $dado;
    if ($id_objetivo) {
        // Obtener nombre del jugador objetivo
        $nombre = $pdo->prepare("SELECT nombre FROM usuario WHERE idUsuario = ?");
        $nombre->execute([$id_objetivo]);
        $nombreJugador = $nombre->fetchColumn();
        $msg .= " para " . $nombreJugador;
    } else {
        $msg .= " para todos los jugadores";
    }

    $pdo->prepare("INSERT INTO mensajes (id_usuario, id_partida, mensaje, tipo) VALUES (?, ?, ?, 'sistema')")
        ->execute([$idMaster, $id_partida, $msg]);

    echo json_encode(["estado" => "ok"]);

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al activar la tirada"]);
}
?>
