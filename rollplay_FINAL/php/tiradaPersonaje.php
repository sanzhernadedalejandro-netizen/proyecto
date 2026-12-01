<?php
session_start();
require_once 'llamadaBD.php';

// Comprobar que hay sesion activa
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

// Caracteristicas a tirar
$caracteristicas = ['fuerza', 'destreza', 'constitucion', 'inteligencia', 'sabiduria', 'carisma'];

try {
    $resultados = [];

    foreach ($caracteristicas as $caracteristica) {

        // Tirar 4d6
        $dados = [];
        for ($i = 0; $i < 4; $i++) {
            $dados[] = rand(1, 6);
        }

        // Descartar el dado mas bajo
        $dadosOrdenados = $dados;
        sort($dadosOrdenados);
        array_shift($dadosOrdenados); // elimina el menor

        // Sumar los 3 dados restantes
        $suma = array_sum($dadosOrdenados);

        // Guardar la tirada en la BD
        $sql = $pdo->prepare("INSERT INTO tiradas (id_usuario, id_partida, tipo_dado, resultado, motivo) VALUES (?, ?, 'd6', ?, ?)");
        $sql->execute([$idUsuario, $id_partida, $suma, "Creacion personaje - " . ucfirst($caracteristica)]);

        // Guardar resultado con detalle de dados
        $resultados[$caracteristica] = [
            "dados"     => $dados,          // los 4 dados tirados
            "resultado" => $suma            // suma de los 3 mejores
        ];
    }

    echo json_encode([
        "estado"     => "ok",
        "resultados" => $resultados
    ]);

} catch (PDOException $e) {
    echo json_encode(["estado" => "error", "mensaje" => "Error al guardar las tiradas"]);
}
?>
