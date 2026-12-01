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
    // Comprobar que es master
    $check = $pdo->prepare("SELECT tipo_jugador FROM jugador WHERE id_usuario = ? AND id_partida = ?");
    $check->execute([$idUsuario, $id_partida]);
    $jugador = $check->fetch(PDO::FETCH_ASSOC);

    if (!$jugador || $jugador['tipo_jugador'] != 'master') {
        echo json_encode(["estado" => "error", "mensaje" => "Solo el master puede subir el mapa"]);
        exit;
    }

    // Comprobar que se subio un archivo
    if (!isset($_FILES['mapa']) || $_FILES['mapa']['error'] != 0) {
        echo json_encode(["estado" => "error", "mensaje" => "No se recibio ninguna imagen"]);
        exit;
    }

    $archivo   = $_FILES['mapa'];
    $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
    $permitidos = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    if (!in_array($extension, $permitidos)) {
        echo json_encode(["estado" => "error", "mensaje" => "Formato de imagen no permitido"]);
        exit;
    }

    // Crear carpeta si no existe
    $carpeta = "../uploads/mapas/";
    if (!is_dir($carpeta)) {
        mkdir($carpeta, 0755, true);
    }

    // Guardar con nombre unico por partida
    $nombreArchivo = "mapa_" . $id_partida . "." . $extension;
    $ruta          = $carpeta . $nombreArchivo;

    if (!move_uploaded_file($archivo['tmp_name'], $ruta)) {
        echo json_encode(["estado" => "error", "mensaje" => "Error al guardar la imagen"]);
        exit;
    }

    // Guardar la ruta en la BD
    $rutaPublica = "uploads/mapas/" . $nombreArchivo;
    $update = $pdo->prepare("UPDATE partidas SET mapa = ? WHERE id_partida = ?");
    $update->execute([$rutaPublica, $id_partida]);

    echo json_encode([
        "estado" => "ok",
        "ruta"   => $rutaPublica
    ]);

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al subir el mapa"]);
}
?>
