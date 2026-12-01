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
    // Insertar al jugador en la partida
    $sql = $pdo->prepare("INSERT INTO jugador (id_usuario, id_partida, tipo_jugador, estado_conexion) VALUES (?, ?, 'jugador', 'conectado')");
    $sql->execute([$idUsuario, $id_partida]);
 
    // Actualizar el numero de jugadores en la partida
    $update = $pdo->prepare("UPDATE partidas SET numero_jugadores = numero_jugadores + 1 WHERE id_partida = ?");
    $update->execute([$id_partida]);
 
    echo json_encode(["estado" => "ok"]);
 
} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al unirse a la partida"]);
}
?>
 