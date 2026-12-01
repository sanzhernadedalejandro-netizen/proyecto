<?php
session_start();
require_once 'llamadaBD.php';

// Comprobar que hay sesion activa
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
    // Comprobar que el usuario es master de esa partida
    $check = $pdo->prepare("SELECT tipo_jugador FROM jugador WHERE id_usuario = ? AND id_partida = ?");
    $check->execute([$idUsuario, $id_partida]);
    $jugador = $check->fetch(PDO::FETCH_ASSOC);

    if (!$jugador || $jugador['tipo_jugador'] != 'master') {
        echo json_encode(["estado" => "error", "mensaje" => "No tienes permiso para eliminar esta partida"]);
        exit;
    }

    // Eliminar primero los registros relacionados
    $pdo->prepare("DELETE FROM jugador WHERE id_partida = ?")->execute([$id_partida]);

    // Eliminar la partida
    $pdo->prepare("DELETE FROM partidas WHERE id_partida = ?")->execute([$id_partida]);

    echo json_encode(["estado" => "ok"]);

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al eliminar la partida"]);
}
?>