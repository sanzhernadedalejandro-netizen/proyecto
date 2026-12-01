<?php
session_start();
require_once 'llamadaBD.php';

// Comprobar que hay sesion activa
if (!isset($_SESSION['idUsuario'])) {
    echo json_encode(["estado" => "error", "mensaje" => "No hay sesion activa"]);
    exit;
}

try {
    // Obtener razas
    $razas = $pdo->query("SELECT id_raza, nombre FROM razas ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);

    // Obtener clases
    $clases = $pdo->query("SELECT id_clase, nombre FROM clases ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);

    // Obtener trasfondos
    $trasfondos = $pdo->query("SELECT id_trasfondo, nombre FROM trasfondos ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);

    // Obtener alineamientos
    $alineamientos = $pdo->query("SELECT id_alineamiento, nombre FROM alineamientos")->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "estado"       => "ok",
        "razas"        => $razas,
        "clases"       => $clases,
        "trasfondos"   => $trasfondos,
        "alineamientos"=> $alineamientos
    ]);

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al obtener los catalogos"]);
}
?>
