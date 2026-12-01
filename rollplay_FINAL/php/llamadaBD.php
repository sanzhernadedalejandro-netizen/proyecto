<?php
$host     = "sql213.infinityfree.com";
$dbname   = "if0_41700487_rollplay";  // ← este es el nombre correcto
$usuario  = "if0_41700487";
$password = "IceGYbpF5O4opFp";

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $usuario,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error de conexión"]);
    exit;
}
?>