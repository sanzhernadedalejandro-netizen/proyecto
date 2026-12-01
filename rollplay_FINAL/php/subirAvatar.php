<?php
session_start();
require_once 'llamadaBD.php';

if (!isset($_SESSION['idUsuario'])) {
    echo json_encode(["estado" => "error", "mensaje" => "No hay sesion activa"]);
    exit;
}

$idUsuario = $_SESSION['idUsuario'];

if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] != 0) {
    echo json_encode(["estado" => "error", "mensaje" => "No se recibio ninguna imagen"]);
    exit;
}

$archivo   = $_FILES['avatar'];
$extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
$permitidos = ['jpg', 'jpeg', 'png', 'webp'];

if (!in_array($extension, $permitidos)) {
    echo json_encode(["estado" => "error", "mensaje" => "Formato no permitido. Usa JPG, PNG o WEBP"]);
    exit;
}

// Maximo 2MB
if ($archivo['size'] > 2 * 1024 * 1024) {
    echo json_encode(["estado" => "error", "mensaje" => "La imagen no puede superar 2MB"]);
    exit;
}

try {
    $imagenData  = file_get_contents($archivo['tmp_name']);
    $tipoMimo    = $archivo['type'];
    $tamanoBytes = $archivo['size'];

    $sql = $pdo->prepare("UPDATE usuario SET Imagen = ?, tipo_mimo = ?, tamano_bytes = ? WHERE idUsuario = ?");
    $sql->execute([$imagenData, $tipoMimo, $tamanoBytes, $idUsuario]);

    // Devolver imagen en base64 para preview
    $imagenBase64 = "data:" . $tipoMimo . ";base64," . base64_encode($imagenData);

    echo json_encode([
        "estado" => "ok",
        "imagen" => $imagenBase64
    ]);

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al guardar la imagen"]);
}
?>
