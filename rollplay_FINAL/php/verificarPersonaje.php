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
    // Comprobar si es master — el master no necesita personaje
    $checkMaster = $pdo->prepare("SELECT tipo_jugador FROM jugador WHERE id_usuario = ? AND id_partida = ?");
    $checkMaster->execute([$idUsuario, $id_partida]);
    $jugador = $checkMaster->fetch(PDO::FETCH_ASSOC);

    if (!$jugador) {
        echo json_encode(["estado" => "error", "mensaje" => "No eres parte de esta partida"]);
        exit;
    }

    if ($jugador['tipo_jugador'] == 'master') {
        echo json_encode(["estado" => "ok", "tipo" => "master", "id_usuario" => $_SESSION['idUsuario']]);
        exit;
    }

    // Comprobar si tiene personaje
    $check = $pdo->prepare("SELECT id_personaje FROM personaje WHERE id_usuario = ? AND id_partida = ?");
    $check->execute([$idUsuario, $id_partida]);
    $personaje = $check->fetch(PDO::FETCH_ASSOC);

    if ($personaje) {
        echo json_encode(["estado" => "ok", "tipo" => "jugador", "id_personaje" => $personaje['id_personaje'], "id_usuario" => $_SESSION['idUsuario']]);
    } else {
        echo json_encode(["estado" => "sin_personaje"]);
    }

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al verificar personaje"]);
}
?>
