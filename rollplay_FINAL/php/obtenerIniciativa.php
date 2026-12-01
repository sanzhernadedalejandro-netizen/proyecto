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
    $sql = $pdo->prepare("
        SELECT nombre, resultado, turno, es_enemigo
        FROM iniciativa
        WHERE id_partida = ?
        ORDER BY resultado DESC, turno ASC
    ");
    $sql->execute([$id_partida]);
    $iniciativa = $sql->fetchAll(PDO::FETCH_ASSOC);

    // Obtener turno actual de la partida
    $turno = $pdo->prepare("SELECT turno_actual, combate_activo FROM partidas WHERE id_partida = ?");
    $turno->execute([$id_partida]);
    $partida = $turno->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        "estado"        => "ok",
        "iniciativa"    => $iniciativa,
        "combate_activo"=> $partida['combate_activo'],
        "turno_actual"  => $partida['turno_actual']
    ]);

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al obtener iniciativa"]);
}
?>
