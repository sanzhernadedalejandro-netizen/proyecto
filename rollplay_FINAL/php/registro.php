<?php
require_once 'llamadaBD.php';

$nombre    = $_POST['nombre'];
$contrasena = $_POST['contrasena'];
$email     = $_POST['email'];

// Comprobar si ya existe el usuario o el email
$sql = $pdo->prepare("SELECT nombre, correo FROM usuario WHERE nombre = ? OR correo = ?");
$sql->execute([$nombre, $email]);
$cuenta = $sql->fetch(PDO::FETCH_ASSOC);

if ($cuenta) {
    echo json_encode(["estado" => "existe"]);
    exit;
}

// Guardar contrasena con hash seguro
$contrasenaHash = password_hash($contrasena, PASSWORD_DEFAULT);

// Generar token unico de verificacion
$token     = bin2hex(random_bytes(32));
$expiracion = date('Y-m-d H:i:s', strtotime('+24 hours'));

// Insertar usuario con estado inactivo y token
$insert = $pdo->prepare("INSERT INTO usuario (nombre, correo, estado, contrasena, token_verificacion, token_expiracion) VALUES (?, ?, 'inactivo', ?, ?, ?)");
$insert->execute([$nombre, $email, $contrasenaHash, $token, $expiracion]);

// Enviar email de verificacion con PHPMailer
require_once 'PHPMailer/src/PHPMailer.php';
require_once 'PHPMailer/src/SMTP.php';
require_once 'PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

$enlace = "https://rollplay.kesug.com/php/verificarEmail.php?token=" . $token;

try {
    $mail = new PHPMailer(true);

    // Configuracion SMTP Gmail
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'ash.dsh1999@gmail.com';
    $mail->Password   = 'wwhhvaleetggbxyk';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;
    $mail->CharSet    = 'UTF-8';

    // Remitente y destinatario
    $mail->setFrom('ash.dsh1999@gmail.com', 'Proyecto Roll');
    $mail->addAddress($email, $nombre);

    // Contenido del email
    $mail->isHTML(true);
    $mail->Subject = 'Verifica tu cuenta - Proyecto Roll';
    $mail->Body    = '
        <div style="background:#0f0d0a; padding:40px; font-family:Arial,sans-serif;">
            <h1 style="color:#c9a84c; font-size:28px;">[COMBATE] PROYECTO ROLL</h1>
            <p style="color:#e8dfc8; font-size:16px;">Hola <strong>' . $nombre . '</strong>,</p>
            <p style="color:#e8dfc8; font-size:16px;">Gracias por registrarte. Haz clic en el botón para activar tu cuenta:</p>
            <a href="' . $enlace . '" style="display:inline-block; margin:24px 0; background:#c9a84c; color:#0f0d0a; padding:14px 32px; border-radius:4px; text-decoration:none; font-weight:bold; font-size:14px; letter-spacing:2px;">
                ACTIVAR CUENTA
            </a>
            <p style="color:#8a7d5a; font-size:13px;">Este enlace caduca en 24 horas.</p>
            <p style="color:#8a7d5a; font-size:13px;">Si no te has registrado en Proyecto Roll ignora este mensaje.</p>
        </div>
    ';
    $mail->AltBody = "Hola $nombre, activa tu cuenta entrando en este enlace: $enlace (caduca en 24 horas)";

    $mail->send();
    echo json_encode(["estado" => "email_enviado"]);

} catch (Exception $e) {
    echo json_encode(["estado" => "error_email", "mensaje" => $mail->ErrorInfo]);
}
?>
