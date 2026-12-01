<?php
session_start();
require_once 'llamadaBD.php';

if (!isset($_SESSION['idUsuario'])) {
    echo json_encode(["estado" => "error", "mensaje" => "No hay sesion activa"]);
    exit;
}

$idUsuario    = $_SESSION['idUsuario'];
$id_partida   = $_POST['id_partida'];
$id_objeto    = $_POST['id_objeto'];
$accion       = $_POST['accion']; // 'usar' o 'quitar'

if (empty($id_partida) || empty($id_objeto) || empty($accion)) {
    echo json_encode(["estado" => "error", "mensaje" => "Faltan datos"]);
    exit;
}

try {
    // Verificar que el objeto pertenece al personaje del usuario
    $check = $pdo->prepare("
        SELECT i.id_objeto, i.nombre, i.cantidad, i.equipado
        FROM inventario i
        JOIN personaje p ON i.id_personaje = p.id_personaje
        WHERE i.id_objeto = ? AND p.id_usuario = ? AND p.id_partida = ?
    ");
    $check->execute([$id_objeto, $idUsuario, $id_partida]);
    $objeto = $check->fetch(PDO::FETCH_ASSOC);

    if (!$objeto) {
        echo json_encode(["estado" => "error", "mensaje" => "Objeto no encontrado"]);
        exit;
    }

    if ($accion == 'usar') {
        // Reducir cantidad en 1
        if ($objeto['cantidad'] > 1) {
            $pdo->prepare("UPDATE inventario SET cantidad = cantidad - 1 WHERE id_objeto = ?")
                ->execute([$id_objeto]);
        } else {
            // Si solo queda 1 eliminar el objeto
            $pdo->prepare("DELETE FROM inventario WHERE id_objeto = ?")
                ->execute([$id_objeto]);
        }

        // Mensaje en el chat
        $pdo->prepare("INSERT INTO mensajes (id_usuario, id_partida, mensaje, tipo) VALUES (?, ?, ?, 'sistema')")
            ->execute([$idUsuario, $id_partida, "[OBJETO] " . $_SESSION['nombre'] . " usa " . $objeto['nombre']]);

        echo json_encode(["estado" => "ok", "accion" => "usar", "nombre" => $objeto['nombre']]);

    } elseif ($accion == 'quitar') {
        // Eliminar objeto del inventario
        $pdo->prepare("DELETE FROM inventario WHERE id_objeto = ?")
            ->execute([$id_objeto]);

        echo json_encode(["estado" => "ok", "accion" => "quitar", "nombre" => $objeto['nombre']]);
    }

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al usar el objeto"]);
}
?>
