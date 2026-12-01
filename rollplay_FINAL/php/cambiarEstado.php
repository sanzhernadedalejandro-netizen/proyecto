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
    // Comprobar que es master
    $check = $pdo->prepare("SELECT tipo_jugador FROM jugador WHERE id_usuario = ? AND id_partida = ?");
    $check->execute([$idUsuario, $id_partida]);
    $jugador = $check->fetch(PDO::FETCH_ASSOC);

    if (!$jugador || $jugador['tipo_jugador'] != 'master') {
        echo json_encode(["estado" => "error", "mensaje" => "Solo el master puede cambiar el estado"]);
        exit;
    }

    // Obtener estado actual
    $sql = $pdo->prepare("SELECT estado FROM partidas WHERE id_partida = ?");
    $sql->execute([$id_partida]);
    $partida = $sql->fetch(PDO::FETCH_ASSOC);

    // Calcular siguiente estado
    $siguiente = [
        'en_espera' => 'en_curso',
        'en_curso'  => 'terminada',
        'terminada' => 'en_espera'
    ];

    $nuevoEstado = $siguiente[$partida['estado']];

    // Actualizar estado
    $update = $pdo->prepare("UPDATE partidas SET estado = ? WHERE id_partida = ?");
    $update->execute([$nuevoEstado, $id_partida]);

    // Insertar mensaje de sistema en el chat
    $textos = [
        'en_curso'  => '[INICIO] La partida ha comenzado',
        'terminada' => '[FIN] La partida ha terminado',
        'en_espera' => '[PAUSA] La partida está en espera'
    ];

    $ins = $pdo->prepare("INSERT INTO mensajes (id_usuario, id_partida, mensaje, tipo) VALUES (?, ?, ?, 'sistema')");
    $ins->execute([$idUsuario, $id_partida, $textos[$nuevoEstado]]);

    echo json_encode([
        "estado"       => "ok",
        "nuevo_estado" => $nuevoEstado
    ]);

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al cambiar el estado"]);
}
?>
