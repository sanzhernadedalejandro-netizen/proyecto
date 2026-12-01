<?php
session_start();
require_once 'llamadaBD.php';

if (!isset($_SESSION['idUsuario'])) {
    echo json_encode(["estado" => "error", "mensaje" => "No hay sesion activa"]);
    exit;
}

$id_partida = $_POST['id_partida'];

if (empty($id_partida)) {
    echo json_encode(["estado" => "error", "mensaje" => "Falta el id de la partida"]);
    exit;
}

try {
    $sql = $pdo->prepare("SELECT mapa, nom_campana, estado, codigo_acceso, combate_activo, turno_actual FROM partidas WHERE id_partida = ?");
    $sql->execute([$id_partida]);
    $partida = $sql->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        "estado"          => "ok",
        "mapa"            => $partida['mapa'],
        "nom_campana"     => $partida['nom_campana'],
        "estado_partida"  => $partida['estado'],
        "codigo_acceso"   => $partida['codigo_acceso'],
        "combate_activo"  => $partida['combate_activo'],
        "turno_actual"    => $partida['turno_actual']
    ]);

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al obtener el mapa"]);
}
?>
