<?php
session_start();
require_once 'llamadaBD.php';

if (!isset($_SESSION['idUsuario'])) {
    echo json_encode(["estado" => "error", "mensaje" => "No hay sesion activa"]);
    exit;
}

$idMaster   = $_SESSION['idUsuario'];
$id_partida = $_POST['id_partida'];
$xp         = intval($_POST['xp']);

if (empty($id_partida) || $xp <= 0) {
    echo json_encode(["estado" => "error", "mensaje" => "Cantidad de XP invalida"]);
    exit;
}

// Umbrales de XP por nivel D&D 5e
$umbralesXP = [
    1  =>      0,
    2  =>    300,
    3  =>    900,
    4  =>   2700,
    5  =>   6500,
    6  =>  14000,
    7  =>  23000,
    8  =>  34000,
    9  =>  48000,
    10 =>  64000,
    11 =>  85000,
    12 => 100000,
    13 => 120000,
    14 => 140000,
    15 => 165000,
    16 => 195000,
    17 => 225000,
    18 => 265000,
    19 => 305000,
    20 => 355000
];

// Dado de golpe por clase
$dadoGolpe = [
    1  => 12, // Barbaro
    2  =>  8, // Bardo
    3  =>  8, // Clerigo
    4  =>  8, // Druida
    5  => 10, // Guerrero
    6  =>  8, // Monje
    7  => 10, // Paladin
    8  => 10, // Explorador
    9  =>  8, // Pillo
    10 =>  6, // Hechicero
    11 =>  8, // Brujo
    12 =>  6, // Mago
    13 =>  8  // Artificero
];

try {
    // Comprobar que es master
    $check = $pdo->prepare("SELECT tipo_jugador FROM jugador WHERE id_usuario = ? AND id_partida = ?");
    $check->execute([$idMaster, $id_partida]);
    $master = $check->fetch(PDO::FETCH_ASSOC);

    if (!$master || $master['tipo_jugador'] != 'master') {
        echo json_encode(["estado" => "error", "mensaje" => "Solo el master puede dar experiencia"]);
        exit;
    }

    // Obtener todos los personajes de la partida
    $sql = $pdo->prepare("SELECT id_personaje, nombre, nivel, experiencia, id_clase, constitucion FROM personaje WHERE id_partida = ?");
    $sql->execute([$id_partida]);
    $personajes = $sql->fetchAll(PDO::FETCH_ASSOC);

    if (empty($personajes)) {
        echo json_encode(["estado" => "error", "mensaje" => "No hay personajes en la partida"]);
        exit;
    }

    $subidasNivel = [];

    foreach ($personajes as $personaje) {
        $nuevaXP    = $personaje['experiencia'] + $xp;
        $nivelActual = $personaje['nivel'];
        $nuevoNivel  = $nivelActual;

        // Comprobar si sube de nivel
        foreach ($umbralesXP as $nivel => $umbral) {
            if ($nuevaXP >= $umbral && $nivel > $nivelActual && $nivel <= 20) {
                $nuevoNivel = $nivel;
            }
        }

        // Calcular nueva vida maxima si sube de nivel
        $nuevaVidaMaxima = null;
        if ($nuevoNivel > $nivelActual) {
            $dado    = $dadoGolpe[$personaje['id_clase']] ?? 8;
            $modCon  = floor(($personaje['constitucion'] - 10) / 2);
            $vidaExtra = ($dado + $modCon) * ($nuevoNivel - $nivelActual);

            // Obtener vida actual
            $vSql = $pdo->prepare("SELECT vida_maxima FROM personaje WHERE id_personaje = ?");
            $vSql->execute([$personaje['id_personaje']]);
            $vidaActual = $vSql->fetch(PDO::FETCH_ASSOC)['vida_maxima'];
            $nuevaVidaMaxima = $vidaActual + $vidaExtra;

            $subidasNivel[] = $personaje['nombre'] . " ha subido al nivel " . $nuevoNivel;
        }

        // Actualizar personaje
        if ($nuevaVidaMaxima !== null) {
            $upd = $pdo->prepare("UPDATE personaje SET experiencia = ?, nivel = ?, vida_maxima = vida_maxima + ? WHERE id_personaje = ?");
            $upd->execute([$nuevaXP, $nuevoNivel, $vidaExtra, $personaje['id_personaje']]);
        } else {
            $upd = $pdo->prepare("UPDATE personaje SET experiencia = ? WHERE id_personaje = ?");
            $upd->execute([$nuevaXP, $personaje['id_personaje']]);
        }

        // Insertar mensaje en el chat si subio de nivel
        if ($nuevoNivel > $nivelActual) {
            $msg = "🎉 " . $personaje['nombre'] . " ha subido al nivel " . $nuevoNivel . "!";
            $pdo->prepare("INSERT INTO mensajes (id_usuario, id_partida, mensaje, tipo) VALUES (?, ?, ?, 'sistema')")
                ->execute([$idMaster, $id_partida, $msg]);
        }
    }

    // Mensaje de XP en el chat
    $msgXP = "⭐ El master ha dado " . $xp . " puntos de experiencia a todos los jugadores";
    $pdo->prepare("INSERT INTO mensajes (id_usuario, id_partida, mensaje, tipo) VALUES (?, ?, ?, 'sistema')")
        ->execute([$idMaster, $id_partida, $msgXP]);

    echo json_encode([
        "estado"       => "ok",
        "xp_dada"      => $xp,
        "subidas_nivel" => $subidasNivel
    ]);

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al dar experiencia"]);
}
?>
