<?php
session_start();
require_once 'llamadaBD.php';

if (!isset($_SESSION['idUsuario'])) {
    echo json_encode(["estado" => "error", "mensaje" => "No hay sesion activa"]);
    exit;
}

$idUsuario       = $_SESSION['idUsuario'];
$contrasenaActual = $_POST['contrasena_actual'];
$contrasenaNueva  = $_POST['contrasena_nueva'];

if (empty($contrasenaActual) || empty($contrasenaNueva)) {
    echo json_encode(["estado" => "error", "mensaje" => "Faltan campos obligatorios"]);
    exit;
}

// Validar nueva contrasena
if (!preg_match('/^(?=.*[A-Z])(?=.*[a-z])(?=.*[0-9])(?=.*[.]).{8,64}$/', $contrasenaNueva)) {
    echo json_encode(["estado" => "error", "mensaje" => "La contrasena debe tener minimo 8 caracteres, una mayuscula, una minuscula, un numero y un punto"]);
    exit;
}

try {
    // Obtener contrasena actual
    $sql = $pdo->prepare("SELECT contrasena FROM usuario WHERE idUsuario = ?");
    $sql->execute([$idUsuario]);
    $usuario = $sql->fetch(PDO::FETCH_ASSOC);

    // Verificar que la actual es correcta
    if (!password_verify($contrasenaActual, $usuario['contrasena'])) {
        echo json_encode(["estado" => "error", "mensaje" => "La contrasena actual es incorrecta"]);
        exit;
    }

    // Guardar nueva contrasena con hash
    $hash = password_hash($contrasenaNueva, PASSWORD_DEFAULT);
    $upd  = $pdo->prepare("UPDATE usuario SET contrasena = ? WHERE idUsuario = ?");
    $upd->execute([$hash, $idUsuario]);

    echo json_encode(["estado" => "ok"]);

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al cambiar la contrasena"]);
}
?>
