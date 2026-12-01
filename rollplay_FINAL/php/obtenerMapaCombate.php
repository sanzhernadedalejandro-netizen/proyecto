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
    // Obtener estado del combate y turno actual
    $sqlP = $pdo->prepare("SELECT combate_activo, turno_actual FROM partidas WHERE id_partida = ?");
    $sqlP->execute([$id_partida]);
    $partida = $sqlP->fetch(PDO::FETCH_ASSOC);

    if (!$partida['combate_activo']) {
        echo json_encode(["estado" => "sin_combate"]);
        exit;
    }

    // Obtener todas las fichas activas
    $sql = $pdo->prepare("SELECT * FROM mapa_combate WHERE id_partida = ? AND activo = 1 ORDER BY tipo DESC");
    $sql->execute([$id_partida]);
    $fichas = $sql->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "estado"       => "ok",
        "fichas"       => $fichas,
        "turno_actual" => $partida['turno_actual']
    ]);

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al obtener el mapa"]);
}
?>
