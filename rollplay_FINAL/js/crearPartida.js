document.addEventListener("DOMContentLoaded", inicio);

function inicio() {
    generarCodigo();
    document.getElementById('btn-regenerar').addEventListener('click', generarCodigo);
    document.getElementById("btn-crear").addEventListener("click", creacionPartida);
}

function creacionPartida() {
    // Limpiar errores anteriores
    document.getElementById("errorNombre").textContent = "";
    document.getElementById("errorJugadores").textContent = "";
    document.getElementById("error-msg").textContent = "";

    nom_campana   = document.getElementById("nom_campana").value;
    descripcion   = document.getElementById("descripcion").value;
    max_jugadores = document.getElementById("max_jugadores").value;
    codigo_acceso = document.getElementById("codigo_acceso").value;

    if (nom_campana == "") {
        document.getElementById("errorNombre").textContent = "El nombre de la campaña es obligatorio";
        return;
    }
    if (max_jugadores == "" || max_jugadores == null) {
        document.getElementById("errorJugadores").textContent = "Elige el máximo de jugadores";
        return;
    }

    $.ajax({
        url: "../php/crearPartida.php",
        method: "POST",
        data: { nom_campana: nom_campana, descripcion: descripcion, codigo_acceso: codigo_acceso, max_jugadores: max_jugadores },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok") {
                window.location.href = "registroPartidas.html";
            } else if (res.estado == "codigo_duplicado") {
                document.getElementById("error-msg").textContent = "El código ya está en uso, regeneralo";
            } else {
                document.getElementById("error-msg").textContent = "Error al crear la partida";
            }
        },
        error: function() {
            document.getElementById("error-msg").textContent = "Error de conexión con el servidor";
        }
    });
}

function generarCodigo() {
    var chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    var codigo = '';
    for (var i = 0; i < 6; i++) {
        codigo += chars[Math.floor(Math.random() * chars.length)];
    }
    verificarCodigo(codigo, function(estado) {
        if (estado == "ok") {
            generarCodigo();
            return;
        }
        document.getElementById('codigo-display').textContent = codigo;
        document.getElementById('codigo_acceso').value = codigo;
    });
}

function verificarCodigo(codigo, callback) {
    $.ajax({
        url: "../php/validarCode.php",
        method: "POST",
        data: { codigo: codigo },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            callback(res.estado);
        },
        error: function() {
            callback("error");
        }
    });
}