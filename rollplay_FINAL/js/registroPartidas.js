document.addEventListener("DOMContentLoaded", inicio);

function inicio() {
    verificacionSesion(function(estado) {
        if (estado == "ok") {
            mostrarPartidas();
            document.getElementById("btn-crear").addEventListener("click", crearPartida);
            document.getElementById("btn-unirse").addEventListener("click", unirsePartida);
        } else {
            window.location.href = "../index.html";
        }
    });
}

function crearPartida() {
    window.location.href = "crearPartida.html";
}

function inicioPartida(id_partida) {
    $.ajax({
        url: "../php/verificarPersonaje.php",
        method: "POST",
        data: { id_partida: id_partida },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "sin_personaje") {
                window.location.href = "crearPersonaje.html?id=" + id_partida;
            } else {
                window.location.href = "partida.html?id=" + id_partida;
            }
        },
        error: function() {
            window.location.href = "partida.html?id=" + id_partida;
        }
    });
}

function eliminarPartida(id_partida) {
    if (!confirm("¿Seguro que quieres eliminar esta partida?")) return;

    $.ajax({
        url: "../php/eliminarPartida.php",
        method: "POST",
        data: { id_partida: id_partida },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok") {
                document.getElementById("partida-" + id_partida).remove();
                // Si no quedan partidas mostrar mensaje
                if (document.getElementById("partidas-container").children.length == 0) {
                    document.getElementById("partidas-container").innerHTML = "<p class='partidas-vacio'>No tienes partidas todavía</p>";
                }
            } else {
                document.getElementById("error-codigo").textContent = "Error al eliminar la partida";
            }
        },
        error: function() {
            document.getElementById("error-codigo").textContent = "Error de conexión con el servidor";
        }
    });
}

function unirsePartida() {
    var codigo = document.getElementById("codigo-acceso").value;
    document.getElementById("error-codigo").textContent = "";

    if (codigo == "") {
        document.getElementById("error-codigo").textContent = "Introduce un código";
        return;
    }

    $.ajax({
        url: "../php/validarCode.php",
        method: "POST",
        data: { codigo: codigo },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok") {
                $.ajax({
                    url: "../php/unirsePartida.php",
                    method: "POST",
                    data: { id_partida: res.id_partida },
                    success: function(r) {
                        var resultado = JSON.parse(r);
                        if (resultado.estado == "ok") {
                            // Redirigir a crear personaje porque es la primera vez
                            window.location.href = "crearPersonaje.html?id=" + res.id_partida;
                        } else {
                            document.getElementById("error-codigo").textContent = "Error al unirse a la partida";
                        }
                    },
                    error: function() {
                        document.getElementById("error-codigo").textContent = "Error de conexión con el servidor";
                    }
                });
            } else if (res.estado == "no_encontrada") {
                document.getElementById("error-codigo").textContent = "Código incorrecto o partida no disponible";
            } else if (res.estado == "llena") {
                document.getElementById("error-codigo").textContent = "La partida está llena";
            } else if (res.estado == "ya_unido") {
                document.getElementById("error-codigo").textContent = "Ya estás en esta partida";
            } else {
                document.getElementById("error-codigo").textContent = "Error al unirse a la partida";
            }
        },
        error: function() {
            document.getElementById("error-codigo").textContent = "Error de conexión con el servidor";
        }
    });
}

function verificacionSesion(callback) {
    $.ajax({
        url: "../php/verificacion_sesion.php",
        method: "GET",
        success: function(respuesta) {
            var resultado = JSON.parse(respuesta);
            callback(resultado.estado);
        },
        error: function() {
            callback("error");
        }
    });
}

function mostrarPartidas() {
    $.ajax({
        url: "../php/obtenerPartidas.php",
        method: "POST",
        success: function(resultado) {
            var res = JSON.parse(resultado);

            if (res.estado != "ok") {
                document.getElementById("partidas-container").innerHTML = "<p class='partidas-vacio'>Error al cargar las partidas</p>";
                return;
            }

            if (res.partidas.length == 0) {
                document.getElementById("partidas-container").innerHTML = "<p class='partidas-vacio'>No tienes partidas todavía</p>";
                return;
            }

            var html = "";
            res.partidas.forEach(function(partida) {
                var estadoClase = "estado-" + partida.estado.replace("en_", "");
                var estadoTexto = partida.estado.replace(/_/g, " ").toUpperCase();

                html += "<div class='partida-card' id='partida-" + partida.id_partida + "'>";
                html += "<p class='partida-card-nombre'>" + partida.nom_campana + "</p>";

                if (partida.descripcion) {
                    html += "<p class='partida-card-desc'>" + partida.descripcion + "</p>";
                }

                html += "<div class='partida-card-meta'>";
                html += "<span class='partida-card-jugadores'>" + partida.numero_jugadores + " / " + partida.max_jugadores + " jugadores</span>";
                html += "<span class='partida-card-estado " + estadoClase + "'>" + estadoTexto + "</span>";
                html += "</div>";
                html += "<div class='partida-card-acciones'>";
                html += "<button class='btn-card' id='entrar-" + partida.id_partida + "' onclick='inicioPartida(" + partida.id_partida + ")'>ENTRAR</button>";
                if (partida.tipo_jugador == "master") {
                    html += "<button class='btn-card btn-card-danger' id='eliminar-" + partida.id_partida + "' onclick='eliminarPartida(" + partida.id_partida + ")'>ELIMINAR</button>";
                }
                html += "</div>";
                html += "</div>";
            });

            document.getElementById("partidas-container").innerHTML = html;
        },
        error: function() {
            document.getElementById("partidas-container").innerHTML = "<p class='partidas-vacio'>Error de conexión con el servidor</p>";
        }
    });
}
