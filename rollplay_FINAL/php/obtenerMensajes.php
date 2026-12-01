<?php
session_start();
require_once 'llamadaBD.php';

if (!isset($_SESSION['idUsuario'])) {
    echo json_encode(["estado" => "error", "mensaje" => "No hay sesion activa"]);
    exit;
}

$id_partida = $_POST['id_partida'];
$ultimo_id  = $_POST['ultimo_id'] ?? 0;

if (empty($id_partida)) {
    echo json_encode(["estado" => "error", "mensaje" => "Falta el id de la partida"]);
    exit;
}

try {
    $sql = $pdo->prepare("
        SELECT m.id_mensaje, m.mensaje, m.tipo, m.fecha,
               u.nombre AS nombre_usuario
        FROM mensajes m
        JOIN usuario u ON m.id_usuario = u.idUsuario
        WHERE m.id_partida = ? AND m.id_mensaje > ?
        ORDER BY m.fecha ASC
    ");
    $sql->execute([$id_partida, $ultimo_id]);
    $mensajes = $sql->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "estado"   => "ok",
        "mensajes" => $mensajes
    ]);

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al obtener mensajes"]);
}
?>
