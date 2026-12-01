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
    // Obtener clase y nivel del personaje
    $sqlPj = $pdo->prepare("SELECT id_personaje, id_clase, nivel FROM personaje WHERE id_usuario = ? AND id_partida = ?");
    $sqlPj->execute([$idUsuario, $id_partida]);
    $personaje = $sqlPj->fetch(PDO::FETCH_ASSOC);

    if (!$personaje) {
        echo json_encode(["estado" => "error", "mensaje" => "Personaje no encontrado"]);
        exit;
    }

    // Obtener hechizos disponibles para su clase y nivel
    $sqlH = $pdo->prepare("
        SELECT h.id_hechizo, h.nombre, h.nivel_hechizo, h.escuela, h.descripcion,
               CASE WHEN ph.id_hechizo IS NOT NULL THEN 1 ELSE 0 END AS aprendido
        FROM hechizos h
        JOIN hechizo_clases hc ON h.id_hechizo = hc.id_hechizo
        LEFT JOIN personaje_hechizos ph ON h.id_hechizo = ph.id_hechizo AND ph.id_personaje = ?
        WHERE hc.id_clase = ?
        AND h.nivel_minimo_personaje <= ?
        ORDER BY h.nivel_hechizo ASC, h.nombre ASC
    ");
    $sqlH->execute([$personaje['id_personaje'], $personaje['id_clase'], $personaje['nivel']]);
    $hechizos = $sqlH->fetchAll(PDO::FETCH_ASSOC);

    // Obtener hechizos ya aprendidos del personaje
    $sqlAprendidos = $pdo->prepare("
        SELECT h.id_hechizo, h.nombre, h.nivel_hechizo, h.escuela, h.descripcion, ph.preparado
        FROM personaje_hechizos ph
        JOIN hechizos h ON ph.id_hechizo = h.id_hechizo
        WHERE ph.id_personaje = ?
        ORDER BY h.nivel_hechizo ASC, h.nombre ASC
    ");
    $sqlAprendidos->execute([$personaje['id_personaje']]);
    $aprendidos = $sqlAprendidos->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "estado"      => "ok",
        "id_personaje"=> $personaje['id_personaje'],
        "nivel"       => $personaje['nivel'],
        "disponibles" => $hechizos,
        "aprendidos"  => $aprendidos
    ]);

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al obtener hechizos"]);
}
?>
