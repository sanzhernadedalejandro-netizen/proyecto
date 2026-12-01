<?php
session_start();
require_once 'llamadaBD.php';

if (!isset($_SESSION['idUsuario'])) {
    echo json_encode(["estado" => "error", "mensaje" => "No hay sesion activa"]);
    exit;
}

$idUsuario  = $_SESSION['idUsuario'];
$id_partida = $_POST['id_partida'];

if (empty($id_partida)) {
    echo json_encode(["estado" => "error", "mensaje" => "Falta el id de la partida"]);
    exit;
}

try {
    // Comprobar que no es master — el master no puede abandonar
    $check = $pdo->prepare("SELECT tipo_jugador FROM jugador WHERE id_usuario = ? AND id_partida = ?");
    $check->execute([$idUsuario, $id_partida]);
    $jugador = $check->fetch(PDO::FETCH_ASSOC);

    if ($jugador && $jugador['tipo_jugador'] == 'master') {
        echo json_encode(["estado" => "error", "mensaje" => "El master no puede abandonar la partida"]);
        exit;
    }

    // Eliminar personaje si tiene uno
    $pdo->prepare("DELETE FROM inventario WHERE id_personaje IN (SELECT id_personaje FROM personaje WHERE id_usuario = ? AND id_partida = ?)")
        ->execute([$idUsuario, $id_partida]);

    $pdo->prepare("DELETE FROM personaje WHERE id_usuario = ? AND id_partida = ?")
        ->execute([$idUsuario, $id_partida]);

    // Eliminar al jugador de la partida
    $pdo->prepare("DELETE FROM jugador WHERE id_usuario = ? AND id_partida = ?")
        ->execute([$idUsuario, $id_partida]);

    // Actualizar numero de jugadores
    $pdo->prepare("UPDATE partidas SET numero_jugadores = numero_jugadores - 1 WHERE id_partida = ? AND numero_jugadores > 0")
        ->execute([$id_partida]);

    echo json_encode(["estado" => "ok"]);

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al abandonar la partida"]);
}
?>
