<?php
session_start();
require_once 'llamadaBD.php';

// Comprobar que hay sesion activa
if (!isset($_SESSION['idUsuario'])) {
    echo json_encode(["estado" => "error", "mensaje" => "No hay sesion activa"]);
    exit;
}

$id_partida   = $_POST['id_partida'];
$nombre       = $_POST['nombre'];
$tipo         = $_POST['tipo'];
$nivel        = $_POST['nivel'];
$fuerza       = $_POST['fuerza'];
$destreza     = $_POST['destreza'];
$constitucion = $_POST['constitucion'];
$inteligencia = $_POST['inteligencia'];
$sabiduria    = $_POST['sabiduria'];
$carisma      = $_POST['carisma'];
$vida_maxima  = $_POST['vida_maxima'];
$clase_armadura = $_POST['clase_armadura'];
$velocidad    = $_POST['velocidad'];
$bono_ataque  = $_POST['bono_ataque'];
$dano         = $_POST['dano'];
$habilidades  = $_POST['habilidades'];
$descripcion  = $_POST['descripcion'];

// Validar campos obligatorios
if (empty($nombre) || empty($id_partida)) {
    echo json_encode(["estado" => "error", "mensaje" => "El nombre del enemigo es obligatorio"]);
    exit;
}

try {
    // Comprobar que el usuario es master de esa partida
    $check = $pdo->prepare("SELECT tipo_jugador FROM jugador WHERE id_usuario = ? AND id_partida = ?");
    $check->execute([$_SESSION['idUsuario'], $id_partida]);
    $jugador = $check->fetch(PDO::FETCH_ASSOC);

    if (!$jugador || $jugador['tipo_jugador'] != 'master') {
        echo json_encode(["estado" => "error", "mensaje" => "Solo el master puede crear enemigos"]);
        exit;
    }

    // Insertar el enemigo
    $sql = $pdo->prepare("
        INSERT INTO enemigos (
            id_partida, nombre, tipo, nivel,
            fuerza, destreza, constitucion, inteligencia, sabiduria, carisma,
            vida_maxima, vida_actual, clase_armadura, velocidad,
            bono_ataque, dano, habilidades, descripcion
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $sql->execute([
        $id_partida, $nombre, $tipo, $nivel,
        $fuerza, $destreza, $constitucion, $inteligencia, $sabiduria, $carisma,
        $vida_maxima, $vida_maxima, $clase_armadura, $velocidad,
        $bono_ataque, $dano, $habilidades, $descripcion
    ]);

    $id_enemigo = $pdo->lastInsertId();

    echo json_encode([
        "estado"     => "ok",
        "id_enemigo" => $id_enemigo,
        "nombre"     => $nombre
    ]);

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al guardar el enemigo"]);
}
?>
