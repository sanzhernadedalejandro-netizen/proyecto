<?php
session_start();
require_once 'llamadaBD.php';

// Comprobar que hay sesion activa
if (!isset($_SESSION['idUsuario'])) {
    echo json_encode(["estado" => "error", "mensaje" => "No hay sesion activa"]);
    exit;
}

$idUsuario = $_SESSION['idUsuario'];

try {
    // Obtener las partidas del usuario con su rol
    $sql = $pdo->prepare("
        SELECT p.id_partida, p.nom_campana, p.descripcion, 
               p.numero_jugadores, p.max_jugadores, p.estado,
               j.tipo_jugador
        FROM partidas p
        JOIN jugador j ON p.id_partida = j.id_partida
        WHERE j.id_usuario = ?
        AND p.estado != 'terminada'
        ORDER BY p.fecha_creacion DESC
    ");
    $sql->execute([$idUsuario]);
    $partidas = $sql->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "estado"   => "ok",
        "partidas" => $partidas
    ]);

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al obtener las partidas"]);
}
?>