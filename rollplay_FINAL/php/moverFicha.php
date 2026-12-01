<?php
session_start();
require_once 'llamadaBD.php';

if (!isset($_SESSION['idUsuario'])) {
    echo json_encode(["estado" => "error", "mensaje" => "No hay sesion activa"]);
    exit;
}

$idUsuario  = $_SESSION['idUsuario'];
$id_partida = $_POST['id_partida'];
$id_ficha   = $_POST['id_ficha'];  // id de mapa_combate
$nuevo_x    = intval($_POST['x']);
$nuevo_y    = intval($_POST['y']);

if (empty($id_partida) || !isset($nuevo_x) || !isset($nuevo_y)) {
    echo json_encode(["estado" => "error", "mensaje" => "Faltan datos"]);
    exit;
}

// Validar que está dentro de la cuadrícula
if ($nuevo_x < 0 || $nuevo_x > 14 || $nuevo_y < 0 || $nuevo_y > 14) {
    echo json_encode(["estado" => "error", "mensaje" => "Posicion fuera del mapa"]);
    exit;
}

try {
    // Obtener la ficha
    $check = $pdo->prepare("SELECT * FROM mapa_combate WHERE id = ? AND id_partida = ?");
    $check->execute([$id_ficha, $id_partida]);
    $ficha = $check->fetch(PDO::FETCH_ASSOC);

    if (!$ficha) {
        echo json_encode(["estado" => "error", "mensaje" => "Ficha no encontrada"]);
        exit;
    }

    // Comprobar permisos:
    // - Master puede mover cualquier ficha
    // - Jugador solo puede mover su propia ficha en su turno
    $esmaster = $pdo->prepare("SELECT tipo_jugador FROM jugador WHERE id_usuario = ? AND id_partida = ?");
    $esmaster->execute([$idUsuario, $id_partida]);
    $rol = $esmaster->fetch(PDO::FETCH_ASSOC);

    // Validar turno si hay combate activo
    $checkTurno = $pdo->prepare("SELECT combate_activo, turno_actual FROM partidas WHERE id_partida = ?");
    $checkTurno->execute([$id_partida]);
    $estadoPartida = $checkTurno->fetch(PDO::FETCH_ASSOC);
    $esMasterRol = $rol && $rol['tipo_jugador'] == 'master';

    if ($estadoPartida['combate_activo'] && !$esMasterRol) {
        if ($estadoPartida['turno_actual'] !== null && $estadoPartida['turno_actual'] != $idUsuario) {
            echo json_encode(["estado" => "error", "mensaje" => "No es tu turno"]);
            exit;
        }
    }

    $esMaster = $rol && $rol['tipo_jugador'] == 'master';
    $esPropietario = $ficha['tipo'] == 'jugador' && $ficha['id_referencia'] == $idUsuario;

    // Master solo mueve enemigos, jugador solo su propia ficha
    if ($esMaster && $ficha['tipo'] == 'jugador') {
        echo json_encode(["estado" => "error", "mensaje" => "No puedes mover la ficha de un jugador"]);
        exit;
    }

    if (!$esMaster && !$esPropietario) {
        echo json_encode(["estado" => "error", "mensaje" => "No puedes mover esta ficha"]);
        exit;
    }

    // Calcular distancia en casillas (Chebyshev - movimiento en 8 direcciones como D&D)
    $dx = abs($nuevo_x - $ficha['x']);
    $dy = abs($nuevo_y - $ficha['y']);
    $distancia   = max($dx, $dy);
    $maxCasillas = floor($ficha['velocidad'] / 5); // 30 pies = 6 casillas

    if (!$esMaster && $distancia > $maxCasillas) {
        echo json_encode([
            "estado"  => "error",
            "mensaje" => "No puedes moverte " . $distancia . " casillas, tu velocidad maxima es " . $maxCasillas . " casillas"
        ]);
        exit;
    }

    // El master tampoco puede mover enemigos mas de su velocidad
    if ($esMaster && $ficha['tipo'] == 'enemigo' && $distancia > $maxCasillas) {
        echo json_encode([
            "estado"  => "error",
            "mensaje" => "El enemigo no puede moverse " . $distancia . " casillas, su velocidad maxima es " . $maxCasillas . " casillas"
        ]);
        exit;
    }

    // Comprobar que la casilla no está ocupada
    $ocupada = $pdo->prepare("SELECT id FROM mapa_combate WHERE id_partida = ? AND x = ? AND y = ? AND id != ? AND activo = 1");
    $ocupada->execute([$id_partida, $nuevo_x, $nuevo_y, $id_ficha]);
    if ($ocupada->fetch()) {
        echo json_encode(["estado" => "error", "mensaje" => "Esa casilla esta ocupada"]);
        exit;
    }

    // Mover ficha
    $pdo->prepare("UPDATE mapa_combate SET x = ?, y = ? WHERE id = ?")
        ->execute([$nuevo_x, $nuevo_y, $id_ficha]);

    echo json_encode([
        "estado" => "ok",
        "x"      => $nuevo_x,
        "y"      => $nuevo_y
    ]);

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al mover la ficha"]);
}
?>
