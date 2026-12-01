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

$modificadores = [
    'fuerza'       => 'fuerza',
    'destreza'     => 'destreza',
    'constitucion' => 'constitucion',
    'inteligencia' => 'inteligencia',
    'sabiduria'    => 'sabiduria',
    'carisma'      => 'carisma'
];

try {
    $sql = $pdo->prepare("SELECT * FROM tiradas_pendientes WHERE id_partida = ? AND id_usuario = ? AND realizada = 0 ORDER BY fecha DESC LIMIT 1");
    $sql->execute([$id_partida, $idUsuario]);
    $pendiente = $sql->fetch(PDO::FETCH_ASSOC);

    if (!$pendiente) {
        echo json_encode(["estado" => "error", "mensaje" => "No tienes ninguna tirada pendiente"]);
        exit;
    }

    $dado      = $pendiente['dado'];
    $caras     = intval(str_replace('d', '', $dado));
    $resultado = rand(1, $caras);

    $modificador = 0;
    $nombreMod   = "";
    $personaje   = null;

    if ($pendiente['caracteristica'] && isset($modificadores[$pendiente['caracteristica']])) {
        $campo = $modificadores[$pendiente['caracteristica']];
        $pjSql = $pdo->prepare("SELECT $campo, nombre, dado_dano, rango_ataque FROM personaje WHERE id_usuario = ? AND id_partida = ?");
        $pjSql->execute([$idUsuario, $id_partida]);
        $personaje = $pjSql->fetch(PDO::FETCH_ASSOC);
        if ($personaje) {
            $modificador = floor(($personaje[$campo] - 10) / 2);
            $nombreMod   = $personaje['nombre'];
        }
    } else {
        $pjSql = $pdo->prepare("SELECT nombre, dado_dano, rango_ataque FROM personaje WHERE id_usuario = ? AND id_partida = ?");
        $pjSql->execute([$idUsuario, $id_partida]);
        $personaje = $pjSql->fetch(PDO::FETCH_ASSOC);
        $nombreMod = $personaje ? $personaje['nombre'] : "";
    }

    $total = $resultado + $modificador;

    $superaCD = null;
    if ($pendiente['cd']) {
        $superaCD = $total >= $pendiente['cd'];
    }

    $ins = $pdo->prepare("INSERT INTO tiradas (id_usuario, id_partida, tipo_dado, resultado, motivo) VALUES (?, ?, ?, ?, ?)");
    $ins->execute([$idUsuario, $id_partida, $dado, $total, ucfirst($pendiente['tipo'])]);

    $pdo->prepare("UPDATE tiradas_pendientes SET realizada = 1 WHERE id = ?")
        ->execute([$pendiente['id']]);
    $pdo->prepare("UPDATE tiradas_pendientes SET realizada = 1 WHERE id_partida = ? AND id_usuario = ? AND realizada = 0")
        ->execute([$id_partida, $idUsuario]);

    $msg = "[DADO] " . $nombreMod . " tira " . strtoupper($pendiente['tipo']) . ": ";
    $msg .= $dado . "(" . $resultado . ")";
    if ($modificador != 0) {
        $msg .= ($modificador > 0 ? " + " : " - ") . abs($modificador);
        $msg .= " (" . ucfirst($pendiente['caracteristica']) . ")";
    }
    $msg .= " = " . $total;
    if ($superaCD !== null) {
        $msg .= $superaCD ? " [OK] Supera CD " . $pendiente['cd'] : " [X] No supera CD " . $pendiente['cd'];
    }

    $pdo->prepare("INSERT INTO mensajes (id_usuario, id_partida, mensaje, tipo) VALUES (?, ?, ?, 'tirada')")
        ->execute([$idUsuario, $id_partida, $msg]);

    if ($pendiente['tipo'] == 'iniciativa') {
        $orden = $pdo->prepare("SELECT COUNT(*) FROM iniciativa WHERE id_partida = ?");
        $orden->execute([$id_partida]);
        $turno = $orden->fetchColumn() + 1;
        $pdo->prepare("INSERT INTO iniciativa (id_partida, id_usuario, nombre, resultado, turno) VALUES (?, ?, ?, ?, ?)")
            ->execute([$id_partida, $idUsuario, $nombreMod, $total, $turno]);
    }

    if ($pendiente['tipo'] == 'ataque' && $personaje) {
        $rangoAtaque = $personaje['rango_ataque'] ?? 1;
        $dadoDano    = $personaje['dado_dano'] ?? 'd6';

        $sqlEnemigos = $pdo->prepare("
            SELECT mc.id, mc.nombre, mc.vida_actual, mc.vida_maxima, mc.x, mc.y,
                   e.clase_armadura, e.id_enemigo,
                   pj.x as px, pj.y as py
            FROM mapa_combate mc
            JOIN enemigos e ON mc.id_referencia = e.id_enemigo
            JOIN mapa_combate pj ON pj.id_referencia = ? AND pj.tipo = 'jugador' AND pj.id_partida = ?
            WHERE mc.id_partida = ? AND mc.tipo = 'enemigo' AND mc.activo = 1
            ORDER BY (ABS(mc.x - pj.x) + ABS(mc.y - pj.y)) ASC
            LIMIT 1
        ");
        $sqlEnemigos->execute([$idUsuario, $id_partida, $id_partida]);
        $enemigo = $sqlEnemigos->fetch(PDO::FETCH_ASSOC);

        if ($enemigo) {
            $distancia = max(abs($enemigo['x'] - $enemigo['px']), abs($enemigo['y'] - $enemigo['py']));
            $enRango   = $distancia <= $rangoAtaque;

            if ($enRango && $total >= $enemigo['clase_armadura']) {
                $carasDano     = intval(str_replace('d', '', $dadoDano));
                $resultadoDano = rand(1, $carasDano);
                $nuevaVida     = max(0, $enemigo['vida_actual'] - $resultadoDano);
                $activo        = $nuevaVida > 0 ? 1 : 0;

                $pdo->prepare("UPDATE mapa_combate SET vida_actual = ?, activo = ? WHERE id = ?")
                    ->execute([$nuevaVida, $activo, $enemigo['id']]);
                $pdo->prepare("UPDATE enemigos SET vida_actual = ? WHERE id_enemigo = ?")
                    ->execute([$nuevaVida, $enemigo['id_enemigo']]);

                $msgDano = "[COMBATE] " . $nombreMod . " impacta a " . $enemigo['nombre'] .
                           "! " . $dadoDano . "(" . $resultadoDano . ") de dano. " .
                           "Vida: " . $nuevaVida . "/" . $enemigo['vida_maxima'];
                if ($nuevaVida == 0) $msgDano .= " — [Ha caido!]";

                $pdo->prepare("INSERT INTO mensajes (id_usuario, id_partida, mensaje, tipo) VALUES (?, ?, ?, 'sistema')")
                    ->execute([$idUsuario, $id_partida, $msgDano]);

                if ($nuevaVida == 0) {
                    $checkEnemigos = $pdo->prepare("SELECT COUNT(*) FROM mapa_combate WHERE id_partida = ? AND tipo = 'enemigo' AND activo = 1");
                    $checkEnemigos->execute([$id_partida]);
                    $enemigosVivos = $checkEnemigos->fetchColumn();

                    if ($enemigosVivos == 0) {
                        $pdo->prepare("DELETE FROM iniciativa WHERE id_partida = ?")->execute([$id_partida]);
                        $pdo->prepare("DELETE FROM tiradas_pendientes WHERE id_partida = ?")->execute([$id_partida]);
                        $pdo->prepare("UPDATE partidas SET combate_activo = 0, turno_actual = NULL, tirada_activa = NULL, tirada_dado = NULL, tirada_objetivo = NULL, tirada_cd = NULL, tirada_caracteristica = NULL WHERE id_partida = ?")->execute([$id_partida]);
                        $pdo->prepare("INSERT INTO mensajes (id_usuario, id_partida, mensaje, tipo) VALUES (?, ?, '[COMBATE] Todos los enemigos han sido derrotados! Victoria!', 'sistema')")
                            ->execute([$idUsuario, $id_partida]);
                    }
                }
            } elseif ($enRango) {
                $pdo->prepare("INSERT INTO mensajes (id_usuario, id_partida, mensaje, tipo) VALUES (?, ?, ?, 'sistema')")
                    ->execute([$idUsuario, $id_partida, "[COMBATE] " . $nombreMod . " ataca a " . $enemigo['nombre'] . " pero falla (CA " . $enemigo['clase_armadura'] . ")"]);
            } else {
                $pdo->prepare("INSERT INTO mensajes (id_usuario, id_partida, mensaje, tipo) VALUES (?, ?, '[COMBATE] Ningun enemigo en rango de ataque', 'sistema')")
                    ->execute([$idUsuario, $id_partida]);
            }
        }
    }

    echo json_encode([
        "estado"      => "ok",
        "dado"        => $dado,
        "resultado"   => $resultado,
        "modificador" => $modificador,
        "total"       => $total,
        "supera_cd"   => $superaCD
    ]);

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al realizar la tirada: " . $e->getMessage()]);
}
?>
