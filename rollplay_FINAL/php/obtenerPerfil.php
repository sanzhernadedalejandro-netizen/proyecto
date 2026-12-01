<?php
session_start();
require_once 'llamadaBD.php';

if (!isset($_SESSION['idUsuario'])) {
    echo json_encode(["estado" => "error", "mensaje" => "No hay sesion activa"]);
    exit;
}

$idUsuario = $_SESSION['idUsuario'];

try {
    // Datos del usuario
    $sql = $pdo->prepare("SELECT nombre, correo, Imagen, tipo_mimo FROM usuario WHERE idUsuario = ?");
    $sql->execute([$idUsuario]);
    $usuario = $sql->fetch(PDO::FETCH_ASSOC);

    // Estadisticas
    $partidas = $pdo->prepare("SELECT COUNT(*) FROM jugador WHERE id_usuario = ?");
    $partidas->execute([$idUsuario]);
    $totalPartidas = $partidas->fetchColumn();

    $master = $pdo->prepare("SELECT COUNT(*) FROM jugador WHERE id_usuario = ? AND tipo_jugador = 'master'");
    $master->execute([$idUsuario]);
    $totalMaster = $master->fetchColumn();

    $personajes = $pdo->prepare("SELECT COUNT(*) FROM personaje WHERE id_usuario = ?");
    $personajes->execute([$idUsuario]);
    $totalPersonajes = $personajes->fetchColumn();

    $tiradas = $pdo->prepare("SELECT COUNT(*) FROM tiradas WHERE id_usuario = ?");
    $tiradas->execute([$idUsuario]);
    $totalTiradas = $tiradas->fetchColumn();

    // Convertir imagen a base64 si existe
    $imagenBase64 = null;
    if ($usuario['Imagen']) {
        $imagenBase64 = "data:" . $usuario['tipo_mimo'] . ";base64," . base64_encode($usuario['Imagen']);
    }

    echo json_encode([
        "estado"  => "ok",
        "nombre"  => $usuario['nombre'],
        "correo"  => $usuario['correo'],
        "imagen"  => $imagenBase64,
        "stats"   => [
            "partidas"   => $totalPartidas,
            "master"     => $totalMaster,
            "personajes" => $totalPersonajes,
            "tiradas"    => $totalTiradas
        ]
    ]);

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al obtener el perfil"]);
}
?>
