<?php
session_start();
require_once 'llamadaBD.php';

if (!isset($_SESSION['idUsuario'])) {
    echo json_encode(["estado" => "error", "mensaje" => "No hay sesion activa"]);
    exit;
}

$idMaster     = $_SESSION['idUsuario'];
$id_partida   = $_POST['id_partida'];
$id_expulsado = $_POST['id_usuario']; // jugador a expulsar

if (empty($id_partida) || empty($id_expulsado)) {
    echo json_encode(["estado" => "error", "mensaje" => "Faltan datos"]);
    exit;
}

try {
    // Comprobar que quien llama es master
    $check = $pdo->prepare("SELECT tipo_jugador FROM jugador WHERE id_usuario = ? AND id_partida = ?");
    $check->execute([$idMaster, $id_partida]);
    $master = $check->fetch(PDO::FETCH_ASSOC);

    if (!$master || $master['tipo_jugador'] != 'master') {
        echo json_encode(["estado" => "error", "mensaje" => "Solo el master puede expulsar jugadores"]);
        exit;
    }

    // Comprobar que el expulsado no es el propio master
    if ($id_expulsado == $idMaster) {
        echo json_encode(["estado" => "error", "mensaje" => "No puedes expulsarte a ti mismo"]);
        exit;
    }

    // Comprobar que el jugador está en la partida
    $checkJugador = $pdo->prepare("SELECT tipo_jugador FROM jugador WHERE id_usuario = ? AND id_partida = ?");
    $checkJugador->execute([$id_expulsado, $id_partida]);
    $jugador = $checkJugador->fetch(PDO::FETCH_ASSOC);

    if (!$jugador) {
        echo json_encode(["estado" => "error", "mensaje" => "El jugador no esta en esta partida"]);
        exit;
    }

    // Eliminar inventario del personaje
    $pdo->prepare("DELETE FROM inventario WHERE id_personaje IN (SELECT id_personaje FROM personaje WHERE id_usuario = ? AND id_partida = ?)")
        ->execute([$id_expulsado, $id_partida]);

    // Eliminar personaje
    $pdo->prepare("DELETE FROM personaje WHERE id_usuario = ? AND id_partida = ?")
        ->execute([$id_expulsado, $id_partida]);

    // Eliminar jugador de la partida
    $pdo->prepare("DELETE FROM jugador WHERE id_usuario = ? AND id_partida = ?")
        ->execute([$id_expulsado, $id_partida]);

    // Actualizar contador de jugadores
    $pdo->prepare("UPDATE partidas SET numero_jugadores = numero_jugadores - 1 WHERE id_partida = ? AND numero_jugadores > 0")
        ->execute([$id_partida]);

    // Insertar mensaje de sistema en el chat
    $pdo->prepare("INSERT INTO mensajes (id_usuario, id_partida, mensaje, tipo) VALUES (?, ?, '[AVISO] Un jugador ha sido expulsado de la partida', 'sistema')")
        ->execute([$idMaster, $id_partida]);

    echo json_encode(["estado" => "ok"]);

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al expulsar al jugador"]);
}
?>
