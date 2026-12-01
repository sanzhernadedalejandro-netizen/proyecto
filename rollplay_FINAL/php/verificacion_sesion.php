<?php
session_start();
require_once 'llamadaBD.php';

// Comprobar que hay sesion activa
if (!isset($_SESSION['nombre'])) {
    echo json_encode(["estado" => "error", "mensaje" => "No hay sesion activa"]);
    exit;
}

try {
    $sql = $pdo->prepare("UPDATE usuario SET ultima_actividad = NOW() WHERE idUsuario = ?");
    $sql->execute([$_SESSION['idUsuario']]);
    echo json_encode(["estado" => "ok"]);
} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error de base de datos"]);
}
?>
