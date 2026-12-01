<?php
session_start();
require_once 'llamadaBD.php';

if (!isset($_SESSION['idUsuario'])) {
    echo json_encode(["estado" => "error", "mensaje" => "No hay sesion activa"]);
    exit;
}

$idUsuario    = $_SESSION['idUsuario'];
$id_partida   = $_POST['id_partida'];
$id_personaje = $_POST['id_personaje'];
$vida_actual  = $_POST['vida_actual'];

if (empty($id_partida) || empty($id_personaje)) {
    echo json_encode(["estado" => "error", "mensaje" => "Faltan datos"]);
    exit;
}

try {
    // Obtener vida maxima para no pasarse
    $check = $pdo->prepare("SELECT vida_maxima FROM personaje WHERE id_personaje = ? AND id_usuario = ?");
    $check->execute([$id_personaje, $idUsuario]);
    $personaje = $check->fetch(PDO::FETCH_ASSOC);

    if (!$personaje) {
        echo json_encode(["estado" => "error", "mensaje" => "Personaje no encontrado"]);
        exit;
    }

    // Limitar vida entre 0 y vida_maxima
    $vida_actual = max(0, min($vida_actual, $personaje['vida_maxima']));

    $sql = $pdo->prepare("UPDATE personaje SET vida_actual = ? WHERE id_personaje = ? AND id_usuario = ?");
    $sql->execute([$vida_actual, $id_personaje, $idUsuario]);

    echo json_encode([
        "estado"      => "ok",
        "vida_actual" => $vida_actual
    ]);

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al actualizar la vida"]);
}
?>
