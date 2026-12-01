<?php
session_start();
require_once 'llamadaBD.php';

if (!isset($_SESSION['idUsuario'])) {
    echo json_encode(["estado" => "error", "mensaje" => "No hay sesion activa"]);
    exit;
}

$idMaster   = $_SESSION['idUsuario'];
$id_partida = $_POST['id_partida'];
$id_ficha   = $_POST['id_ficha'];
$dano       = intval($_POST['dano'] ?? 0);
$curacion   = intval($_POST['curacion'] ?? 0);

if (empty($id_partida) || empty($id_ficha)) {
    echo json_encode(["estado" => "error", "mensaje" => "Faltan datos"]);
    exit;
}

try {
    // Comprobar que es master
    $check = $pdo->prepare("SELECT tipo_jugador FROM jugador WHERE id_usuario = ? AND id_partida = ?");
    $check->execute([$idMaster, $id_partida]);
    $master = $check->fetch(PDO::FETCH_ASSOC);

    if (!$master || $master['tipo_jugador'] != 'master') {
        echo json_encode(["estado" => "error", "mensaje" => "Solo el master puede modificar la vida"]);
        exit;
    }

    // Obtener ficha actual
    $sql = $pdo->prepare("SELECT * FROM mapa_combate WHERE id = ? AND id_partida = ?");
    $sql->execute([$id_ficha, $id_partida]);
    $ficha = $sql->fetch(PDO::FETCH_ASSOC);

    if (!$ficha) {
        echo json_encode(["estado" => "error", "mensaje" => "Ficha no encontrada"]);
        exit;
    }

    // Calcular nueva vida
    $nuevaVida = $ficha['vida_actual'] - $dano + $curacion;
    $nuevaVida = max(0, min($nuevaVida, $ficha['vida_maxima']));

    // Actualizar vida en mapa_combate
    $pdo->prepare("UPDATE mapa_combate SET vida_actual = ? WHERE id = ?")
        ->execute([$nuevaVida, $id_ficha]);

    // Si es enemigo actualizar también en tabla enemigos
    if ($ficha['tipo'] == 'enemigo') {
        $pdo->prepare("UPDATE enemigos SET vida_actual = ? WHERE id_enemigo = ?")
            ->execute([$nuevaVida, $ficha['id_referencia']]);
    }

    // Si es jugador actualizar también en tabla personaje
    if ($ficha['tipo'] == 'jugador') {
        $pdo->prepare("UPDATE personaje SET vida_actual = ? WHERE id_usuario = ? AND id_partida = ?")
            ->execute([$nuevaVida, $ficha['id_referencia'], $id_partida]);
    }

    // Si la vida llega a 0 marcar como inactivo
    $activo = $nuevaVida > 0 ? 1 : 0;
    $pdo->prepare("UPDATE mapa_combate SET activo = ? WHERE id = ?")
        ->execute([$activo, $id_ficha]);

    // Mensaje en el chat
    if ($dano > 0) {
        $msg = "[COMBATE] " . $ficha['nombre'] . " recibe " . $dano . " puntos de dano. Vida restante: " . $nuevaVida . "/" . $ficha['vida_maxima'];
        if ($nuevaVida == 0) $msg .= " — [Ha caido!]";
    } else {
        $msg = "[COMBATE] " . $ficha['nombre'] . " se cura " . $curacion . " puntos. Vida: " . $nuevaVida . "/" . $ficha['vida_maxima'];
    }

    $pdo->prepare("INSERT INTO mensajes (id_usuario, id_partida, mensaje, tipo) VALUES (?, ?, ?, 'sistema')")
        ->execute([$idMaster, $id_partida, $msg]);

    echo json_encode([
        "estado"     => "ok",
        "vida_actual" => $nuevaVida,
        "vida_maxima" => $ficha['vida_maxima'],
        "activo"     => $activo
    ]);

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al actualizar la vida"]);
}
?>
