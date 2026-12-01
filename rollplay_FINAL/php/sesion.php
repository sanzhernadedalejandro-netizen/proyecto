<?php
session_start();
require_once 'llamadaBD.php';

$nombre    = $_POST['nombre'];
$contrasena = $_POST['contrasena'];

// Buscar usuario por nombre
$sql = $pdo->prepare("SELECT idUsuario, nombre, contrasena, estado FROM usuario WHERE nombre = ?");
$sql->execute([$nombre]);
$cuenta = $sql->fetch(PDO::FETCH_ASSOC);

// Comprobar que existe y la contrasena es correcta
if (!$cuenta || !password_verify($contrasena, $cuenta['contrasena'])) {
    echo json_encode(["estado" => "error", "mensaje" => "Usuario o contrasena incorrectos"]);
    exit;
}

// Comprobar que la cuenta esta activada
if ($cuenta['estado'] !== 'activo') {
    echo json_encode(["estado" => "no_verificado", "mensaje" => "Debes verificar tu email antes de iniciar sesion"]);
    exit;
}

// Todo correcto — guardar sesion y actualizar ultima actividad
$_SESSION['idUsuario'] = $cuenta['idUsuario'];
$_SESSION['nombre']    = $cuenta['nombre'];

$update = $pdo->prepare("UPDATE usuario SET estado = 'activo', ultima_actividad = NOW() WHERE idUsuario = ?");
$update->execute([$cuenta['idUsuario']]);

echo json_encode(["estado" => "exito"]);
?>
