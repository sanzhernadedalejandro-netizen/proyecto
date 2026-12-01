<?php
session_start();
require_once 'llamadaBD.php';

if (!isset($_SESSION['idUsuario'])) {
    echo json_encode(["estado" => "error", "mensaje" => "No hay sesion activa"]);
    exit;
}

$idUsuario  = $_SESSION['idUsuario'];
$id_partida = $_POST['id_partida'];

if (!isset($_FILES['imagen']) || $_FILES['imagen']['error'] != 0) {
    echo json_encode(["estado" => "error", "mensaje" => "No se recibio ninguna imagen"]);
    exit;
}

$archivo    = $_FILES['imagen'];
$extension  = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
$permitidos = ['jpg', 'jpeg', 'png', 'webp'];

if (!in_array($extension, $permitidos)) {
    echo json_encode(["estado" => "error", "mensaje" => "Formato no permitido. Usa JPG, PNG o WEBP"]);
    exit;
}

if ($archivo['size'] > 2 * 1024 * 1024) {
    echo json_encode(["estado" => "error", "mensaje" => "La imagen no puede superar 2MB"]);
    exit;
}

try {
    $imagenData = file_get_contents($archivo['tmp_name']);
    $tipoMimo   = $archivo['type'];

    $sql = $pdo->prepare("UPDATE personaje SET imagen = ?, tipo_mimo = ? WHERE id_usuario = ? AND id_partida = ?");
    $sql->execute([$imagenData, $tipoMimo, $idUsuario, $id_partida]);

    // Devolver imagen en base64 y actualizar mapa_combate
    $imagenBase64 = "data:" . $tipoMimo . ";base64," . base64_encode($imagenData);

    // Actualizar imagen en mapa_combate si hay combate activo
    $pdo->prepare("UPDATE mapa_combate SET imagen = ? WHERE id_referencia = ? AND tipo = 'jugador' AND id_partida = ?")
        ->execute([$imagenBase64, $idUsuario, $id_partida]);

    echo json_encode(["estado" => "ok", "imagen" => $imagenBase64]);

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al guardar la imagen"]);
}
?>
