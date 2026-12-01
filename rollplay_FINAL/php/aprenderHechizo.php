<?php
session_start();
require_once 'llamadaBD.php';

if (!isset($_SESSION['idUsuario'])) {
    echo json_encode(["estado" => "error", "mensaje" => "No hay sesion activa"]);
    exit;
}

$idUsuario    = $_SESSION['idUsuario'];
$id_partida   = $_POST['id_partida'];
$id_hechizo   = $_POST['id_hechizo'];
$id_personaje = $_POST['id_personaje'];

if (empty($id_partida) || empty($id_hechizo) || empty($id_personaje)) {
    echo json_encode(["estado" => "error", "mensaje" => "Faltan datos"]);
    exit;
}

try {
    // Comprobar que el personaje pertenece al usuario
    $check = $pdo->prepare("SELECT id_clase, nivel FROM personaje WHERE id_personaje = ? AND id_usuario = ? AND id_partida = ?");
    $check->execute([$id_personaje, $idUsuario, $id_partida]);
    $personaje = $check->fetch(PDO::FETCH_ASSOC);

    if (!$personaje) {
        echo json_encode(["estado" => "error", "mensaje" => "Personaje no encontrado"]);
        exit;
    }

    // Comprobar que el hechizo existe y es de su clase
    $checkH = $pdo->prepare("
        SELECT h.id_hechizo, h.nombre, h.nivel_minimo_personaje
        FROM hechizos h
        JOIN hechizo_clases hc ON h.id_hechizo = hc.id_hechizo
        WHERE h.id_hechizo = ? AND hc.id_clase = ?
    ");
    $checkH->execute([$id_hechizo, $personaje['id_clase']]);
    $hechizo = $checkH->fetch(PDO::FETCH_ASSOC);

    if (!$hechizo) {
        echo json_encode(["estado" => "error", "mensaje" => "Hechizo no disponible para tu clase"]);
        exit;
    }

    // Comprobar que tiene el nivel necesario
    if ($personaje['nivel'] < $hechizo['nivel_minimo_personaje']) {
        echo json_encode(["estado" => "error", "mensaje" => "Necesitas nivel " . $hechizo['nivel_minimo_personaje'] . " para aprender este hechizo"]);
        exit;
    }

    // Comprobar que no lo tiene ya aprendido
    $checkAprendido = $pdo->prepare("SELECT id_hechizo FROM personaje_hechizos WHERE id_personaje = ? AND id_hechizo = ?");
    $checkAprendido->execute([$id_personaje, $id_hechizo]);
    if ($checkAprendido->fetch()) {
        echo json_encode(["estado" => "ya_aprendido", "mensaje" => "Ya conoces este hechizo"]);
        exit;
    }

    // Insertar hechizo
    $sql = $pdo->prepare("INSERT INTO personaje_hechizos (id_personaje, id_hechizo, preparado) VALUES (?, ?, 1)");
    $sql->execute([$id_personaje, $id_hechizo]);

    echo json_encode([
        "estado"  => "ok",
        "nombre"  => $hechizo['nombre']
    ]);

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al aprender el hechizo"]);
}
?>
