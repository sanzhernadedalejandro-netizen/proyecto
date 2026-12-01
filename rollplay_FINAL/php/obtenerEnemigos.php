<?php
session_start();
require_once 'llamadaBD.php';

// Comprobar que hay sesion activa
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
    $sql = $pdo->prepare("
        SELECT id_enemigo, nombre, tipo, nivel,
               fuerza, destreza, constitucion, inteligencia, sabiduria, carisma,
               vida_maxima, vida_actual, clase_armadura, velocidad,
               bono_ataque, dano, habilidades, descripcion
        FROM enemigos
        WHERE id_partida = ?
        ORDER BY nombre ASC
    ");
    $sql->execute([$id_partida]);
    $enemigos = $sql->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "estado"   => "ok",
        "enemigos" => $enemigos
    ]);

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al obtener los enemigos"]);
}
?>
