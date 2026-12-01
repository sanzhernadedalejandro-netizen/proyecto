<?php
session_start();
require_once 'llamadaBD.php';

// Comprobar que hay sesion activa
if (!isset($_SESSION['idUsuario'])) {
    echo json_encode(["estado" => "error", "mensaje" => "No hay sesion activa"]);
    exit;
}

$code = $_POST["codigo"];

// Validar que el codigo no este vacio
if (empty($code)) {
    echo json_encode(["estado" => "error", "mensaje" => "El codigo no puede estar vacio"]);
    exit;
}

try {
    // Buscar la partida con ese codigo que no este terminada
    $sql = $pdo->prepare("SELECT id_partida, nom_campana, numero_jugadores, max_jugadores FROM partidas WHERE codigo_acceso = ? AND estado != 'terminada'");
    $sql->execute([$code]);
    $partida = $sql->fetch(PDO::FETCH_ASSOC);

    if (!$partida) {
        echo json_encode(["estado" => "no_encontrada", "mensaje" => "Codigo incorrecto o partida no disponible"]);
        exit;
    }

    // Comprobar que la partida no esta llena
    if ($partida['numero_jugadores'] >= $partida['max_jugadores']) {
        echo json_encode(["estado" => "llena", "mensaje" => "La partida esta llena"]);
        exit;
    }

    // Comprobar que el jugador no esta ya en la partida
    $check = $pdo->prepare("SELECT id_usuario FROM jugador WHERE id_usuario = ? AND id_partida = ?");
    $check->execute([$_SESSION['idUsuario'], $partida['id_partida']]);
    if ($check->fetch()) {
        echo json_encode(["estado" => "ya_unido", "mensaje" => "Ya estas en esta partida"]);
        exit;
    }

    // Todo correcto — devolver datos de la partida
    echo json_encode([
        "estado"     => "ok",
        "id_partida" => $partida['id_partida'],
        "nom_campana"=> $partida['nom_campana']
    ]);

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error de base de datos"]);
}
?>