<?php
session_start();
require_once 'llamadaBD.php';

if (!isset($_SESSION['idUsuario'])) {
    echo json_encode(["estado" => "error", "mensaje" => "No hay sesion activa"]);
    exit;
}

$idUsuario = $_SESSION['idUsuario'];

try {
    $sql = $pdo->prepare("SELECT nombre, Imagen, tipo_mimo FROM usuario WHERE idUsuario = ?");
    $sql->execute([$idUsuario]);
    $usuario = $sql->fetch(PDO::FETCH_ASSOC);

    $imagenBase64 = null;
    if ($usuario['Imagen']) {
        $imagenBase64 = "data:" . $usuario['tipo_mimo'] . ";base64," . base64_encode($usuario['Imagen']);
    }

    echo json_encode([
        "estado" => "ok",
        "nombre" => $usuario['nombre'],
        "imagen" => $imagenBase64
    ]);

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al obtener el avatar"]);
}
?>
