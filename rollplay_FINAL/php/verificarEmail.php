<?php
require_once 'llamadaBD.php';

// Comprobar que viene el token en la URL
if (!isset($_GET['token']) || empty($_GET['token'])) {
    header("Location: ../html/inicio.html?error=token_invalido");
    exit;
}

$token = $_GET['token'];

// Buscar el token en la base de datos
$sql = $pdo->prepare("SELECT idUsuario, estado, token_expiracion FROM usuario WHERE token_verificacion = ?");
$sql->execute([$token]);
$usuario = $sql->fetch(PDO::FETCH_ASSOC);

// Si no existe el token
if (!$usuario) {
    header("Location: ../html/inicio.html?error=token_invalido");
    exit;
}

// Si la cuenta ya estaba activa
if ($usuario['estado'] === 'activo') {
    header("Location: ../html/inicio.html?msg=ya_verificado");
    exit;
}

// Si el token ha caducado (más de 24 horas)
if (strtotime($usuario['token_expiracion']) < time()) {
    header("Location: ../html/inicio.html?error=token_caducado");
    exit;
}

// Todo correcto — activar la cuenta y borrar el token
$update = $pdo->prepare("UPDATE usuario SET estado = 'activo', token_verificacion = NULL, token_expiracion = NULL WHERE idUsuario = ?");
$update->execute([$usuario['idUsuario']]);

// Redirigir al login con mensaje de éxito
header("Location: ../html/inicio.html?msg=cuenta_activada");
exit;
?>
