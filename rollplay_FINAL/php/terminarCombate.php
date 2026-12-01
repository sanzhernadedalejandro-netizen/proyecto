<?php
session_start();
require_once 'llamadaBD.php';

if (!isset($_SESSION['idUsuario'])) {
    echo json_encode(["estado" => "error", "mensaje" => "No hay sesion activa"]);
    exit;
}

$idMaster   = $_SESSION['idUsuario'];
$id_partida = $_POST['id_partida'];

if (empty($id_partida)) {
    echo json_encode(["estado" => "error", "mensaje" => "Falta el id de la partida"]);
    exit;
}

try {
    // Comprobar que es master
    $check = $pdo->prepare("SELECT tipo_jugador FROM jugador WHERE id_usuario = ? AND id_partida = ?");
    $check->execute([$idMaster, $id_partida]);
    $master = $check->fetch(PDO::FETCH_ASSOC);

    if (!$master || $master['tipo_jugador'] != 'master') {
        echo json_encode(["estado" => "error", "mensaje" => "Solo el master puede terminar el combate"]);
        exit;
    }

    // Limpiar tabla iniciativa
    $pdo->prepare("DELETE FROM iniciativa WHERE id_partida = ?")
        ->execute([$id_partida]);

    // Limpiar tiradas pendientes
    $pdo->prepare("DELETE FROM tiradas_pendientes WHERE id_partida = ?")
        ->execute([$id_partida]);

    // Limpiar mapa de combate
    $pdo->prepare("DELETE FROM mapa_combate WHERE id_partida = ?")
        ->execute([$id_partida]);

    // Resetear estado de combate en partidas
    $pdo->prepare("UPDATE partidas SET 
        combate_activo       = 0,
        turno_actual         = NULL,
        tirada_activa        = NULL,
        tirada_dado          = NULL,
        tirada_objetivo      = NULL,
        tirada_cd            = NULL,
        tirada_caracteristica = NULL
        WHERE id_partida = ?")
        ->execute([$id_partida]);

    // Mensaje en el chat
    $pdo->prepare("INSERT INTO mensajes (id_usuario, id_partida, mensaje, tipo) VALUES (?, ?, '[COMBATE] El combate ha terminado', 'sistema')")
        ->execute([$idMaster, $id_partida]);

    echo json_encode(["estado" => "ok"]);

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al terminar el combate"]);
}
?>
