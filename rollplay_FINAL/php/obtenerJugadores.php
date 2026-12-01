<?php
session_start();
require_once 'llamadaBD.php';

if (!isset($_SESSION['idUsuario'])) {
    echo json_encode(["estado" => "error", "mensaje" => "No hay sesion activa"]);
    exit;
}

$id_partida = $_POST['id_partida'];

if (empty($id_partida)) {
    echo json_encode(["estado" => "error", "mensaje" => "Falta el id de la partida"]);
    exit;
}

try {
    // Comprobar si el usuario sigue en la partida
    $checkJugador = $pdo->prepare("SELECT id_usuario FROM jugador WHERE id_usuario = ? AND id_partida = ?");
    $checkJugador->execute([$_SESSION['idUsuario'], $id_partida]);
    if (!$checkJugador->fetch()) {
        echo json_encode(["estado" => "expulsado", "mensaje" => "Ya no formas parte de esta partida"]);
        exit;
    }

    // Actualizar estado de conexion del usuario actual
    $update = $pdo->prepare("UPDATE usuario SET ultima_actividad = NOW() WHERE idUsuario = ?");
    $update->execute([$_SESSION['idUsuario']]);

    // Obtener jugadores — conectado si ultima actividad hace menos de 5 minutos
    $sql = $pdo->prepare("
        SELECT u.nombre, j.tipo_jugador, j.id_usuario,
               CASE
                   WHEN u.ultima_actividad > DATE_SUB(NOW(), INTERVAL 5 MINUTE)
                   THEN 'conectado'
                   ELSE 'desconectado'
               END AS estado_conexion
        FROM jugador j
        JOIN usuario u ON j.id_usuario = u.idUsuario
        WHERE j.id_partida = ?
        ORDER BY j.tipo_jugador ASC, u.nombre ASC
    ");
    $sql->execute([$id_partida]);
    $jugadores = $sql->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "estado"   => "ok",
        "jugadores" => $jugadores
    ]);

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al obtener jugadores"]);
}
?>
