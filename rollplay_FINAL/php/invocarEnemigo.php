<?php
session_start();
require_once 'llamadaBD.php';

if (!isset($_SESSION['idUsuario'])) {
    echo json_encode(["estado" => "error", "mensaje" => "No hay sesion activa"]);
    exit;
}

$id_partida = $_POST['id_partida'];
$id_enemigo = $_POST['id_enemigo'];
$idUsuario  = $_SESSION['idUsuario'];

if (empty($id_partida) || empty($id_enemigo)) {
    echo json_encode(["estado" => "error", "mensaje" => "Faltan datos"]);
    exit;
}

try {
    // Comprobar que es master
    $check = $pdo->prepare("SELECT tipo_jugador FROM jugador WHERE id_usuario = ? AND id_partida = ?");
    $check->execute([$idUsuario, $id_partida]);
    $jugador = $check->fetch(PDO::FETCH_ASSOC);

    if (!$jugador || $jugador['tipo_jugador'] != 'master') {
        echo json_encode(["estado" => "error", "mensaje" => "Solo el master puede invocar enemigos"]);
        exit;
    }

    // Obtener datos del enemigo
    $sql = $pdo->prepare("SELECT * FROM enemigos WHERE id_enemigo = ? AND id_partida = ?");
    $sql->execute([$id_enemigo, $id_partida]);
    $enemigo = $sql->fetch(PDO::FETCH_ASSOC);

    if (!$enemigo) {
        echo json_encode(["estado" => "error", "mensaje" => "Enemigo no encontrado"]);
        exit;
    }

    // Insertar mensaje en el chat
    $mensaje = "[COMBATE] El master ha invocado a: " . $enemigo['nombre'] .
               " | Vida: " . $enemigo['vida_actual'] .
               " | CA: " . $enemigo['clase_armadura'] .
               " | Velocidad: " . $enemigo['velocidad'] .
               " | Ataque: +" . $enemigo['bono_ataque'] .
               " | Daño: " . $enemigo['dano'];

    $ins = $pdo->prepare("INSERT INTO mensajes (id_usuario, id_partida, mensaje, tipo) VALUES (?, ?, ?, 'sistema')");
    $ins->execute([$idUsuario, $id_partida, $mensaje]);

    echo json_encode(["estado" => "ok"]);

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al invocar el enemigo"]);
}
?>
