<?php
session_start();
require_once 'llamadaBD.php';

if (!isset($_SESSION['idUsuario'])) {
    echo json_encode(["estado" => "error", "mensaje" => "No hay sesion activa"]);
    exit;
}

$idUsuario  = $_SESSION['idUsuario'];
$id_partida = $_POST['id_partida'];
$mensaje    = $_POST['mensaje'];
$tipo       = $_POST['tipo'] ?? 'chat';

if (empty($id_partida) || empty($mensaje)) {
    echo json_encode(["estado" => "error", "mensaje" => "Faltan datos"]);
    exit;
}

try {
    $sql = $pdo->prepare("INSERT INTO mensajes (id_usuario, id_partida, mensaje, tipo) VALUES (?, ?, ?, ?)");
    $sql->execute([$idUsuario, $id_partida, $mensaje, $tipo]);

    // Actualizar ultima actividad
    $pdo->prepare("UPDATE usuario SET ultima_actividad = NOW() WHERE idUsuario = ?")->execute([$idUsuario]);

    echo json_encode(["estado" => "ok"]);

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al enviar el mensaje"]);
}
?>
