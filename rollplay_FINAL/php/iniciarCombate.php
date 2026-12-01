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

// Colores por clase
$coloresPorClase = [
    1  => "#C84A4A", // Barbaro
    2  => "#A84AC8", // Bardo
    3  => "#E8C97A", // Clerigo
    4  => "#4AC87A", // Druida
    5  => "#4A7AC8", // Guerrero
    6  => "#C8A44A", // Monje
    7  => "#E8E8E8", // Paladin
    8  => "#4AC84A", // Explorador
    9  => "#4AC8C8", // Pillo
    10 => "#C84AC8", // Hechicero
    11 => "#8A4AC8", // Brujo
    12 => "#4A8AC8", // Mago
    13 => "#C8874A", // Artificero
];

try {
    // Comprobar que es master
    $check = $pdo->prepare("SELECT tipo_jugador FROM jugador WHERE id_usuario = ? AND id_partida = ?");
    $check->execute([$idMaster, $id_partida]);
    $master = $check->fetch(PDO::FETCH_ASSOC);

    if (!$master || $master['tipo_jugador'] != 'master') {
        echo json_encode(["estado" => "error", "mensaje" => "Solo el master puede iniciar el combate"]);
        exit;
    }

    // Limpiar mapa anterior
    $pdo->prepare("DELETE FROM mapa_combate WHERE id_partida = ?")
        ->execute([$id_partida]);

    // Obtener jugadores con sus personajes
    $sqlJ = $pdo->prepare("
        SELECT u.idUsuario, p.nombre, p.id_clase, p.vida_actual, p.vida_maxima, p.velocidad, p.rango_ataque
        FROM jugador j
        JOIN usuario u ON j.id_usuario = u.idUsuario
        LEFT JOIN personaje p ON p.id_usuario = u.idUsuario AND p.id_partida = j.id_partida
        WHERE j.id_partida = ? AND j.tipo_jugador = 'jugador'
    ");
    $sqlJ->execute([$id_partida]);
    $jugadores = $sqlJ->fetchAll(PDO::FETCH_ASSOC);

    // Colocar jugadores en la fila inferior (y=13, y=14)
    $ins = $pdo->prepare("INSERT INTO mapa_combate (id_partida, tipo, id_referencia, nombre, inicial, x, y, color, vida_actual, vida_maxima, velocidad, rango_ataque) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    foreach ($jugadores as $i => $jugador) {
        $nombre  = $jugador['nombre'] ?? "J" . ($i + 1);
        $inicial = strtoupper(substr($nombre, 0, 1));
        $color   = $coloresPorClase[$jugador['id_clase']] ?? "#C9A84C";
        $x       = $i * 2;
        $y       = 13;

        $ins->execute([
            $id_partida, 'jugador', $jugador['idUsuario'],
            $nombre, $inicial, $x, $y,
            $color, $jugador['vida_actual'] ?? 10,
            $jugador['vida_maxima'] ?? 10,
            $jugador['velocidad'] ?? 30,
            $jugador['rango_ataque'] ?? 1
        ]);
    }

    // Obtener enemigos invocados de la partida
    $sqlE = $pdo->prepare("SELECT id_enemigo, nombre, vida_actual, vida_maxima, velocidad FROM enemigos WHERE id_partida = ?");
    $sqlE->execute([$id_partida]);
    $enemigos = $sqlE->fetchAll(PDO::FETCH_ASSOC);

    // Colocar enemigos en la fila superior (y=1, y=2)
    foreach ($enemigos as $i => $enemigo) {
        $inicial = strtoupper(substr($enemigo['nombre'], 0, 1));
        $x       = $i * 2 + 1;
        $y       = 1;

        $ins->execute([
            $id_partida, 'enemigo', $enemigo['id_enemigo'],
            $enemigo['nombre'], $inicial, $x, $y,
            "#C84A4A",
            $enemigo['vida_actual'], $enemigo['vida_maxima'],
            $enemigo['velocidad'] ?? 30,
            1  // rango_ataque enemigos = 1 casilla por defecto
        ]);
    }

    // Activar combate en la partida
    $pdo->prepare("UPDATE partidas SET combate_activo = 1 WHERE id_partida = ?")
        ->execute([$id_partida]);

    // Mensaje en el chat
    $pdo->prepare("INSERT INTO mensajes (id_usuario, id_partida, mensaje, tipo) VALUES (?, ?, '[COMBATE] El master ha iniciado el combate. Preparad vuestras armas!', 'sistema')")
        ->execute([$idMaster, $id_partida]);

    echo json_encode(["estado" => "ok"]);

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al iniciar el combate: " . $e->getMessage()]);
}
?>
