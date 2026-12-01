<?php
session_start();
require_once 'llamadaBD.php';

if (!isset($_SESSION['idUsuario'])) {
    echo json_encode(["estado" => "error", "mensaje" => "No hay sesion activa"]);
    exit;
}

$idUsuario  = $_SESSION['idUsuario'];
$nuevoNombre = $_POST['nombre'];

if (empty($nuevoNombre)) {
    echo json_encode(["estado" => "error", "mensaje" => "El nombre no puede estar vacio"]);
    exit;
}

if (!preg_match('/^[a-zA-ZáéíóúÁÉÍÓÚñÑ ]{2,50}$/', $nuevoNombre)) {
    echo json_encode(["estado" => "error", "mensaje" => "El nombre solo puede contener letras y espacios (2-50 caracteres)"]);
    exit;
}

try {
    // Comprobar que el nombre no está en uso
    $check = $pdo->prepare("SELECT idUsuario FROM usuario WHERE nombre = ? AND idUsuario != ?");
    $check->execute([$nuevoNombre, $idUsuario]);
    if ($check->fetch()) {
        echo json_encode(["estado" => "error", "mensaje" => "Ese nombre ya está en uso"]);
        exit;
    }

    $sql = $pdo->prepare("UPDATE usuario SET nombre = ? WHERE idUsuario = ?");
    $sql->execute([$nuevoNombre, $idUsuario]);

    // Actualizar sesion
    $_SESSION['nombre'] = $nuevoNombre;

    echo json_encode(["estado" => "ok", "nombre" => $nuevoNombre]);

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al cambiar el nombre"]);
}
?>
