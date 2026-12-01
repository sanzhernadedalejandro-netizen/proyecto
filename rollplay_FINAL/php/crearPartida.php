<?php
session_start();
require_once 'llamadaBD.php';

// Comprobar que hay sesion activa
if (!isset($_SESSION['idUsuario'])) {
    echo json_encode(["estado" => "error", "mensaje" => "No hay sesion activa"]);
    exit;
}

// Recoger datos del formulario
$nom_campana   = $_POST['nom_campana'];
$descripcion   = $_POST['descripcion'];
$max_jugadores = $_POST['max_jugadores'];
$codigo_acceso = $_POST['codigo_acceso'];
$idUsuario     = $_SESSION['idUsuario'];

// Validar que los campos obligatorios no estén vacíos
if (empty($nom_campana) || empty($max_jugadores) || empty($codigo_acceso)) {
    echo json_encode(["estado" => "error", "mensaje" => "Faltan campos obligatorios"]);
    exit;
}

// Comprobar que el codigo no este ya en uso en otra partida activa
$check = $pdo->prepare("SELECT id_partida FROM partidas WHERE codigo_acceso = ? AND estado != 'terminada'");
$check->execute([$codigo_acceso]);
if ($check->fetch()) {
    echo json_encode(["estado" => "codigo_duplicado", "mensaje" => "El codigo ya esta en uso, regeneralo"]);
    exit;
}

try {
    // Insertar la partida con estado en_espera por defecto
    $sql = $pdo->prepare("INSERT INTO partidas (nom_campana, descripcion, max_jugadores, codigo_acceso, numero_jugadores) VALUES (?, ?, ?, ?, 1)");
    $sql->execute([$nom_campana, $descripcion, $max_jugadores, $codigo_acceso]);

    // Obtener el id de la partida recien creada
    $id_partida = $pdo->lastInsertId();

    // Insertar al creador como master en la tabla jugador
    $jugador = $pdo->prepare("INSERT INTO jugador (id_usuario, id_partida, tipo_jugador, estado_conexion) VALUES (?, ?, 'master', 'conectado')");
    $jugador->execute([$idUsuario, $id_partida]);

    // Devolver id y nombre para que el JS los use
    echo json_encode([
        "estado"      => "ok",
        "id_partida"  => $id_partida,
        "nom_campana" => $nom_campana
    ]);

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al crear la partida"]);
}
?>
