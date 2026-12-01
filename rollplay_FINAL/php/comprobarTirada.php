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
    // Buscar tirada pendiente del jugador
    $sql = $pdo->prepare("
        SELECT * FROM tiradas_pendientes 
        WHERE id_partida = ? AND id_usuario = ? AND realizada = 0 
        ORDER BY fecha DESC LIMIT 1
    ");
    $sql->execute([$id_partida, $idUsuario]);
    $pendiente = $sql->fetch(PDO::FETCH_ASSOC);

    if ($pendiente) {
        echo json_encode([
            "estado"         => "pendiente",
            "tipo"           => $pendiente['tipo'],
            "dado"           => $pendiente['dado'],
            "caracteristica" => $pendiente['caracteristica'],
            "cd"             => $pendiente['cd']
        ]);
    } else {
        echo json_encode(["estado" => "sin_tirada"]);
    }

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al comprobar tirada"]);
}
?>
