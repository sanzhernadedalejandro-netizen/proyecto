<?php
session_start();
require_once 'llamadaBD.php';

if (!isset($_SESSION['idUsuario'])) {
    echo json_encode(["estado" => "error", "mensaje" => "No hay sesion activa"]);
    exit;
}

$idUsuario    = $_SESSION['idUsuario'];
$id_personaje = $_POST['id_personaje'];
$nombre       = $_POST['nombre'];
$cantidad     = $_POST['cantidad'] ?? 1;
$peso         = $_POST['peso']     ?? 0;

if (empty($id_personaje) || empty($nombre)) {
    echo json_encode(["estado" => "error", "mensaje" => "Faltan datos"]);
    exit;
}

try {
    // Comprobar que el personaje pertenece al usuario
    $check = $pdo->prepare("SELECT id_personaje FROM personaje WHERE id_personaje = ? AND id_usuario = ?");
    $check->execute([$id_personaje, $idUsuario]);
    if (!$check->fetch()) {
        echo json_encode(["estado" => "error", "mensaje" => "Personaje no encontrado"]);
        exit;
    }

    // Insertar objeto
    $sql = $pdo->prepare("INSERT INTO inventario (id_personaje, nombre, cantidad, peso) VALUES (?, ?, ?, ?)");
    $sql->execute([$id_personaje, $nombre, $cantidad, $peso]);

    $id_objeto = $pdo->lastInsertId();

    echo json_encode([
        "estado"    => "ok",
        "id_objeto" => $id_objeto,
        "nombre"    => $nombre,
        "cantidad"  => $cantidad
    ]);

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al añadir el objeto"]);
}
?>
