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
    // Obtener datos del personaje
    $sql = $pdo->prepare("
        SELECT p.*, r.nombre AS nombre_raza, c.nombre AS nombre_clase,
               t.nombre AS nombre_trasfondo, a.nombre AS nombre_alineamiento
        FROM personaje p
        LEFT JOIN razas r         ON p.id_raza = r.id_raza
        LEFT JOIN clases c        ON p.id_clase = c.id_clase
        LEFT JOIN trasfondos t    ON p.id_trasfondo = t.id_trasfondo
        LEFT JOIN alineamientos a ON p.id_alineamiento = a.id_alineamiento
        WHERE p.id_usuario = ? AND p.id_partida = ?
    ");
    $sql->execute([$idUsuario, $id_partida]);
    $personaje = $sql->fetch(PDO::FETCH_ASSOC);

    if (!$personaje) {
        echo json_encode(["estado" => "error", "mensaje" => "Personaje no encontrado"]);
        exit;
    }

    // Obtener inventario
    $inv = $pdo->prepare("SELECT * FROM inventario WHERE id_personaje = ? ORDER BY equipado DESC, nombre ASC");
    $inv->execute([$personaje['id_personaje']]);
    $inventario = $inv->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "estado"    => "ok",
        "personaje" => $personaje,
        "inventario"=> $inventario
    ]);

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al obtener el personaje"]);
}
?>
