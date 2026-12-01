<?php
session_start();
require_once 'llamadaBD.php';

if (!isset($_SESSION['idUsuario'])) {
    echo json_encode(["estado" => "error", "mensaje" => "No hay sesion activa"]);
    exit;
}

$idUsuario       = $_SESSION['idUsuario'];
$id_partida      = $_POST['id_partida'];
$nombre          = $_POST['nombre'];
$id_raza         = $_POST['id_raza'];
$id_clase        = $_POST['id_clase'];
$id_trasfondo    = $_POST['id_trasfondo'];
$id_alineamiento = $_POST['id_alineamiento'];
$arma            = $_POST['arma'];
$fuerza          = $_POST['fuerza'];
$destreza        = $_POST['destreza'];
$constitucion    = $_POST['constitucion'];
$inteligencia    = $_POST['inteligencia'];
$sabiduria       = $_POST['sabiduria'];
$carisma         = $_POST['carisma'];
$vida_maxima     = $_POST['vida_maxima'];
$clase_armadura  = $_POST['clase_armadura'];
$velocidad       = $_POST['velocidad'];

if (empty($nombre) || empty($id_raza) || empty($id_clase) || empty($id_partida) || empty($arma)) {
    echo json_encode(["estado" => "error", "mensaje" => "Faltan campos obligatorios"]);
    exit;
}

// Equipo fijo por clase (sin arma, que la elige el jugador)
$equipoPorClase = [
    1  => [["Mochila de explorador", 1, 0.0], ["Cuatro jabalinas", 4, 2.0]],
    2  => [["Mochila de diplomatico", 1, 0.0], ["Laud", 1, 2.0]],
    3  => [["Escudo", 1, 6.0], ["Cota de escamas", 1, 45.0], ["Simbolo sagrado", 1, 0.0], ["Mochila de sacerdote", 1, 0.0]],
    4  => [["Escudo de madera", 1, 6.0], ["Armadura de cuero", 1, 10.0], ["Simbolo druidico", 1, 0.0], ["Mochila de explorador", 1, 0.0]],
    5  => [["Cota de malla", 1, 55.0], ["Escudo", 1, 6.0], ["Ballesta ligera", 1, 5.0], ["Flechas", 20, 0.05], ["Mochila de dungeonero", 1, 0.0]],
    6  => [["Shuriken", 10, 0.1], ["Mochila de explorador", 1, 0.0]],
    7  => [["Escudo", 1, 6.0], ["Cota de malla", 1, 55.0], ["Simbolo sagrado", 1, 0.0], ["Mochila de sacerdote", 1, 0.0]],
    8  => [["Armadura de escamas", 1, 45.0], ["Arco largo", 1, 2.0], ["Flechas", 20, 0.05], ["Mochila de explorador", 1, 0.0]],
    9  => [["Cuero tachonado", 1, 13.0], ["Arco corto", 1, 2.0], ["Flechas", 20, 0.05], ["Herramientas de ladron", 1, 1.0], ["Mochila de ladron", 1, 0.0]],
    10 => [["Mochila de dungeonero", 1, 0.0]],
    11 => [["Armadura de cuero", 1, 10.0], ["Foco arcano", 1, 0.0], ["Mochila de scholar", 1, 0.0]],
    12 => [["Libro de hechizos", 1, 3.0], ["Mochila de scholar", 1, 0.0]],
    13 => [["Escudo", 1, 6.0], ["Cota de escamas", 1, 45.0], ["Herramientas de ladron", 1, 1.0], ["Mochila de dungeonero", 1, 0.0]]
];

try {
    // Comprobar que no tiene ya personaje en esta partida
    $check = $pdo->prepare("SELECT id_personaje FROM personaje WHERE id_usuario = ? AND id_partida = ?");
    $check->execute([$idUsuario, $id_partida]);
    if ($check->fetch()) {
        echo json_encode(["estado" => "ya_existe", "mensaje" => "Ya tienes un personaje en esta partida"]);
        exit;
    }

    // Insertar personaje
    $sql = $pdo->prepare("
        INSERT INTO personaje (
            id_usuario, id_partida, nombre, id_raza, id_clase,
            id_trasfondo, id_alineamiento, fuerza, destreza,
            constitucion, inteligencia, sabiduria, carisma,
            vida_maxima, vida_actual, clase_armadura, velocidad
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $sql->execute([
        $idUsuario, $id_partida, $nombre, $id_raza, $id_clase,
        $id_trasfondo, $id_alineamiento, $fuerza, $destreza,
        $constitucion, $inteligencia, $sabiduria, $carisma,
        $vida_maxima, $vida_maxima, $clase_armadura, $velocidad
    ]);

    $id_personaje = $pdo->lastInsertId();

    // Insertar arma elegida por el jugador
    $inv = $pdo->prepare("INSERT INTO inventario (id_personaje, nombre, cantidad, peso, equipado) VALUES (?, ?, 1, 0, 1)");
    $inv->execute([$id_personaje, $arma]);

    // Insertar equipo fijo de la clase
    if (isset($equipoPorClase[$id_clase])) {
        $inv2 = $pdo->prepare("INSERT INTO inventario (id_personaje, nombre, cantidad, peso) VALUES (?, ?, ?, ?)");
        foreach ($equipoPorClase[$id_clase] as $objeto) {
            $inv2->execute([$id_personaje, $objeto[0], $objeto[1], $objeto[2]]);
        }
    }

    echo json_encode([
        "estado"       => "ok",
        "id_personaje" => $id_personaje
    ]);

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al crear el personaje"]);
}
?>
