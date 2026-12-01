document.addEventListener("DOMContentLoaded", inicio);

var ultimoId  = 0;
var id_partida = new URLSearchParams(window.location.search).get("id");


// Pausar polling cuando la pestaña no esta activa
document.addEventListener("visibilitychange", function() {
    if (document.hidden) {
        console.log("Pestaña oculta - polling pausado");
    }
});

function inicio() {
    // Asignar eventos inmediatamente sin esperar AJAX
    cargarBotonesMaster();
    cargarBotonesJugador();

    // Verificar sesion y rol
    verificarPersonaje();

    document.getElementById("btn-enviar").addEventListener("click", enviarMensaje);

    // Enviar mensaje con Enter
    document.getElementById("mensaje-input").addEventListener("keypress", function(e) {
        if (e.key === "Enter") enviarMensaje();
    });

    // Polling mensajes cada 2 segundos
    setInterval(mostrarMensajes, 7000);

    // Polling jugadores cada 5 segundos
    setInterval(mostrarJugadores, 15000);

    // Polling mapa cada 8 segundos (se inicia desde verificarPersonaje)
    setInterval(obtenerMapa, 12000);

    // Polling tirada pendiente cada 2 segundos (solo jugadores)
    setInterval(comprobarTiradaPendiente, 7000);
}

// ════════════════════════════════════════
// VERIFICAR SESION Y ROL
// ════════════════════════════════════════

function verificarPersonaje() {
    $.ajax({
        url: "../php/verificarPersonaje.php",
        method: "POST",
        data: { id_partida: id_partida },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "sin_personaje") {
                window.location.href = "crearPersonaje.html?id=" + id_partida;
            } else if (res.estado == "ok") {
                miIdUsuario = res.id_usuario || null;
                if (res.tipo == "master") {
                    document.getElementById("acciones-master").style.display = "flex";
                    cargarCodigoPartida();
                } else {
                    document.getElementById("acciones-jugador").style.display = "flex";
                }
                // Cargar datos iniciales
                mostrarMensajes();
                mostrarJugadores();
                obtenerMapa(); // Primera llamada inmediata con rol ya conocido
            } else {
                window.location.href = "../index.html";
            }
        },
        error: function() {
            window.location.href = "../index.html";
        }
    });
}

// ════════════════════════════════════════
// CHAT
// ════════════════════════════════════════

function enviarMensaje() {
    var mensaje = document.getElementById("mensaje-input").value;

    if (mensaje == "") return;

    $.ajax({
        url: "../php/enviarMensaje.php",
        method: "POST",
        data: { id_partida: id_partida, mensaje: mensaje },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok") {
                document.getElementById("mensaje-input").value = "";
                mostrarMensajes();
            } else {
                console.log("Error al enviar el mensaje");
            }
        },
        error: function() {
            console.log("Error de conexion al enviar mensaje");
        }
    });
}

function mostrarMensajes() {
    $.ajax({
        url: "../php/obtenerMensajes.php",
        method: "POST",
        data: { id_partida: id_partida, ultimo_id: ultimoId },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok" && res.mensajes.length > 0) {
                res.mensajes.forEach(function(msg) {
                    var clase = "chat-msg " + msg.tipo;
                    var html  = "<div class='" + clase + "'>";
                    html += "<span class='autor'>" + msg.nombre_usuario + "</span><br>";
                    html += "<span class='texto'>" + msg.mensaje + "</span>";
                    html += "</div>";
                    document.getElementById("chat-messages").innerHTML += html;
                    ultimoId = msg.id_mensaje;
                });
                var chat = document.getElementById("chat-messages");
                chat.scrollTop = chat.scrollHeight;
            }
        },
        error: function() {
            console.log("Error al obtener mensajes");
        }
    });
}

// ════════════════════════════════════════
// JUGADORES CONECTADOS
// ════════════════════════════════════════

function mostrarJugadores() {
    $.ajax({
        url: "../php/obtenerJugadores.php",
        method: "POST",
        data: { id_partida: id_partida },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            // Si el jugador fue expulsado redirigir
            if (res.estado == "error" || res.estado == "expulsado") {
                alert("Has sido expulsado de la partida");
                window.location.href = "registroPartidas.html";
                return;
            }
            if (res.estado == "ok") {
                var html = "";
                res.jugadores.forEach(function(j) {
                    var dot = j.estado_conexion == "conectado" ? "dot" : "dot off";
                    html += "<div class='jugador-item'>";
                    html += "<span class='" + dot + "'></span>";
                    html += j.nombre;
                    if (j.tipo_jugador == "master") html += " (Master)";
                    html += "</div>";
                });
                document.getElementById("jugadores-lista").innerHTML = html;
            }
        },
        error: function() {
            console.log("Error al obtener jugadores");
        }
    });
}

// ════════════════════════════════════════
// MAPA
// ════════════════════════════════════════

function obtenerMapa() {
    $.ajax({
        url: "../php/obtenerMapa.php",
        method: "POST",
        data: { id_partida: id_partida },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok") {
                // Mostrar boton de ver mapa si hay combate activo
                var btnVerMapaMaster = document.getElementById("btn-ver-mapa-master");
                var btnVerMapaJugador = document.getElementById("btn-ver-mapa-combate");
                if (res.combate_activo) {
                    if (btnVerMapaMaster) btnVerMapaMaster.style.display = "flex";
                    if (btnVerMapaJugador) btnVerMapaJugador.style.display = "flex";
                    // Sincronizar turno actual desde el servidor (se mantiene tras recargar)
                    if (res.turno_actual) turnoActual = res.turno_actual;
                    // Mostrar btn siguiente turno al master si hay combate
                    var esMasterPoll = document.getElementById("acciones-master") && document.getElementById("acciones-master").style.display != "none";
                    var btnTurno = document.getElementById("btn-siguiente-turno");
                    if (esMasterPoll && btnTurno) btnTurno.style.display = "flex";
                } else {
                    if (btnVerMapaMaster) btnVerMapaMaster.style.display = "none";
                    if (btnVerMapaJugador) btnVerMapaJugador.style.display = "none";
                    // Cerrar mapa si estaba abierto y termino el combate
                    if (document.getElementById("mapa-combate-overlay").style.display != "none") {
                        cerrarMapaCombate();
                    }
                    // Ocultar btn siguiente turno si el combate terminó
                    var btnTurnoOff = document.getElementById("btn-siguiente-turno");
                    if (btnTurnoOff) btnTurnoOff.style.display = "none";
                }
                // Actualizar nombre campana y estado
                document.getElementById("nombre-campana").textContent = res.nom_campana;

                // Mostrar codigo solo al master
                var codigoEl = document.getElementById("codigo-partida");
                if (codigoEl && res.codigo_acceso) {
                    var esMaster = document.getElementById("acciones-master").style.display != "none";
                    if (esMaster) {
                        codigoEl.style.display = "inline-block";
                        codigoEl.textContent = res.codigo_acceso;
                        codigoEl.title = "Código de acceso: " + res.codigo_acceso;
                    }
                }
                var estadoBadge = document.getElementById("estado-partida");
                estadoBadge.textContent = res.estado_partida.replace("_", " ");
                estadoBadge.className   = "header-estado estado-" + res.estado_partida.replace("en_", "");

                // Mostrar mapa si existe
                if (res.mapa) {
                    document.getElementById("map-placeholder").style.display = "none";
                    var img = document.getElementById("map-img");
                    img.src   = "../" + res.mapa;
                    img.style.display = "block";
                }
            }
        },
        error: function() {
            console.log("Error al obtener el mapa");
        }
    });
}

// ════════════════════════════════════════
// BOTONES MASTER
// ════════════════════════════════════════

function cargarBotonesMaster() {
    document.getElementById("btn-crear-enemigo").addEventListener("click", abrirCrearEnemigo);
    document.getElementById("btn-invocar-enemigo").addEventListener("click", abrirInvocarEnemigo);
    document.getElementById("btn-insertar-mapa").addEventListener("click", function() {
        document.getElementById("input-mapa").click();
    });
    document.getElementById("input-mapa").addEventListener("change", subirMapa);
    document.getElementById("btn-cambiar-estado").addEventListener("click", cambiarEstado);
    document.getElementById("btn-activar-tirada").addEventListener("click", abrirTirada);
    // Eventos ya definidos con onclick en el HTML
    // cerrar-crear-enemigo usa onclick en el HTML
    // btn-guardar-enemigo usa onclick en el HTML
    // invocar-enemigo usa onclick en el HTML
}

// ════════════════════════════════════════
// BOTONES JUGADOR
// ════════════════════════════════════════

function cargarBotonesJugador() {
    ;
}

// ════════════════════════════════════════
// MAPA — SUBIR
// ════════════════════════════════════════

function subirMapa() {
    var archivo = document.getElementById("input-mapa").files[0];
    if (!archivo) return;

    var formData = new FormData();
    formData.append("mapa", archivo);
    formData.append("id_partida", id_partida);

    $.ajax({
        url: "../php/subirMapa.php",
        method: "POST",
        data: formData,
        processData: false,
        contentType: false,
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok") {
                document.getElementById("map-placeholder").style.display = "none";
                var img = document.getElementById("map-img");
                img.src   = "../" + res.ruta + "?t=" + new Date().getTime();
                img.style.display = "block";
            } else {
                alert("Error al subir el mapa: " + res.mensaje);
            }
        },
        error: function() {
            alert("Error de conexion al subir el mapa");
        }
    });
}

// ════════════════════════════════════════
// ESTADO DE LA PARTIDA
// ════════════════════════════════════════

function cambiarEstado() {
    $.ajax({
        url: "../php/cambiarEstado.php",
        method: "POST",
        data: { id_partida: id_partida },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok") {
                obtenerMapa();
                mostrarMensajes();
            } else {
                alert("Error al cambiar el estado");
            }
        },
        error: function() {
            alert("Error de conexion");
        }
    });
}

// ════════════════════════════════════════
// CREAR ENEMIGO
// ════════════════════════════════════════

function abrirCrearEnemigo() {
    document.getElementById("panel-crear-enemigo").style.display = "flex";
}

function cerrarCrearEnemigo() {
    document.getElementById("panel-crear-enemigo").style.display = "none";
    document.getElementById("error-enemigo").textContent = "";
}

function guardarEnemigo() {
    var nombre = document.getElementById("e-nombre").value;
    if (nombre == "") {
        document.getElementById("error-enemigo").textContent = "El nombre es obligatorio";
        return;
    }

    $.ajax({
        url: "../php/guardarEnemigo.php",
        method: "POST",
        data: {
            id_partida:    id_partida,
            nombre:        nombre,
            tipo:          document.getElementById("e-tipo").value,
            nivel:         document.getElementById("e-nivel").value,
            fuerza:        document.getElementById("e-fuerza").value,
            destreza:      document.getElementById("e-destreza").value,
            constitucion:  document.getElementById("e-constitucion").value,
            inteligencia:  document.getElementById("e-inteligencia").value,
            sabiduria:     document.getElementById("e-sabiduria").value,
            carisma:       document.getElementById("e-carisma").value,
            vida_maxima:   document.getElementById("e-vida").value,
            clase_armadura:document.getElementById("e-ca").value,
            velocidad:     document.getElementById("e-velocidad").value,
            bono_ataque:   document.getElementById("e-bono-ataque").value,
            dano:          document.getElementById("e-dano").value,
            habilidades:   document.getElementById("e-habilidades").value,
            descripcion:   document.getElementById("e-descripcion").value
        },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok") {
                cerrarCrearEnemigo();
                // Recargar lista de enemigos
                cargarEnemigos();
            } else {
                document.getElementById("error-enemigo").textContent = res.mensaje;
            }
        },
        error: function() {
            document.getElementById("error-enemigo").textContent = "Error de conexion";
        }
    });
}

// ════════════════════════════════════════
// INVOCAR ENEMIGO
// ════════════════════════════════════════

var enemigosData = {};

function abrirInvocarEnemigo() {
    document.getElementById("panel-invocar-enemigo").style.display = "flex";
    cargarEnemigos();
}

function cerrarInvocarEnemigo() {
    document.getElementById("panel-invocar-enemigo").style.display = "none";
    document.getElementById("preview-enemigo").style.display = "none";
    document.getElementById("error-invocar").textContent = "";
}

function cargarEnemigos() {
    $.ajax({
        url: "../php/obtenerEnemigos.php",
        method: "POST",
        data: { id_partida: id_partida },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok") {
                var select = document.getElementById("select-enemigo");
                select.innerHTML = "<option disabled selected>Elige un enemigo...</option>";
                enemigosData = {};
                res.enemigos.forEach(function(e) {
                    select.innerHTML += "<option value='" + e.id_enemigo + "'>" + e.nombre + "</option>";
                    enemigosData[e.id_enemigo] = e;
                });
            }
        },
        error: function() {
            console.log("Error al cargar enemigos");
        }
    });
}

function previewEnemigo() {
    var id = document.getElementById("select-enemigo").value;
    var e  = enemigosData[id];
    if (!e) return;

    document.getElementById("prev-vida").textContent    = "❤ Vida: " + e.vida_actual + "/" + e.vida_maxima;
    document.getElementById("prev-ca").textContent      = "🛡 CA: " + e.clase_armadura;
    document.getElementById("prev-ataque").textContent  = "⚔ Ataque: +" + e.bono_ataque;
    document.getElementById("prev-dano").textContent    = "💥 Daño: " + e.dano;
    document.getElementById("prev-habilidades").textContent = e.habilidades || "";
    document.getElementById("preview-enemigo").style.display = "block";
}

function invocarEnemigo() {
    var id_enemigo = document.getElementById("select-enemigo").value;
    if (!id_enemigo || id_enemigo == "") {
        document.getElementById("error-invocar").textContent = "Elige un enemigo";
        return;
    }

    $.ajax({
        url: "../php/invocarEnemigo.php",
        method: "POST",
        data: { id_partida: id_partida, id_enemigo: id_enemigo },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok") {
                cerrarInvocarEnemigo();
                mostrarMensajes();
            } else {
                document.getElementById("error-invocar").textContent = res.mensaje;
            }
        },
        error: function() {
            document.getElementById("error-invocar").textContent = "Error de conexion";
        }
    });
}




// ════════════════════════════════════════
// SISTEMA DE TIRADAS
// ════════════════════════════════════════

function cargarJugadoresObjetivo() {
    $.ajax({
        url: "../php/obtenerJugadores.php",
        method: "POST",
        data: { id_partida: id_partida },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok") {
                var select = document.getElementById("tirada-objetivo");
                select.innerHTML = "<option value=''>Todos los jugadores</option>";
                res.jugadores.forEach(function(j) {
                    if (j.tipo_jugador != "master") {
                        select.innerHTML += "<option value='" + j.id_usuario + "'>" + j.nombre + "</option>";
                    }
                });
            }
        }
    });
}

function abrirTirada() {
    document.getElementById("panel-tirada").style.display = "flex";
    document.getElementById("error-tirada-panel").textContent = "";
    // Cargar jugadores en el select de objetivo
    var select = document.getElementById("tirada-objetivo");
    select.innerHTML = "<option value=''>Todos los jugadores</option>";
    $.ajax({
        url: "../php/obtenerJugadores.php",
        method: "POST",
        data: { id_partida: id_partida },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok") {
                res.jugadores.forEach(function(j) {
                    if (j.tipo_jugador != "master") {
                        select.innerHTML += "<option value='" + j.id_usuario + "'>" + j.nombre + "</option>";
                    }
                });
            }
        }
    });
}

function cerrarTirada() {
    document.getElementById("panel-tirada").style.display = "none";
    document.getElementById("error-tirada-panel").textContent = "";
}

function cambiarTipoTirada() {
    var tipo = document.getElementById("tirada-tipo").value;
    var esEvento = tipo == "evento";
    document.getElementById("campo-caracteristica").style.display = esEvento ? "block" : "none";
    document.getElementById("campo-cd").style.display = esEvento ? "block" : "none";
    // Sugerir dado segun tipo
    var dado = document.getElementById("tirada-dado");
    if (tipo == "iniciativa" || tipo == "ataque" || tipo == "evento") dado.value = "d20";
}

function activarTirada() {
    var tipo           = document.getElementById("tirada-tipo").value;
    var dado           = document.getElementById("tirada-dado").value;
    var objetivo       = document.getElementById("tirada-objetivo").value;
    var caracteristica = document.getElementById("tirada-caracteristica").value;
    var cd             = document.getElementById("tirada-cd").value;
    document.getElementById("error-tirada-panel").textContent = "";

    if (!tipo || tipo == "") {
        document.getElementById("error-tirada-panel").textContent = "Elige el tipo de tirada";
        return;
    }

    $.ajax({
        url: "../php/activarTirada.php",
        method: "POST",
        data: {
            id_partida:     id_partida,
            tipo:           tipo,
            dado:           tipo == "iniciativa" ? "d20" : dado,
            id_objetivo:    objetivo === "" ? null : objetivo,
            caracteristica: tipo == "evento" ? caracteristica : null,
            cd:             tipo == "evento" ? cd : null
        },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok") {
                cerrarTirada();
                mostrarMensajes();
            } else {
                document.getElementById("error-tirada-panel").textContent = res.mensaje;
            }
        },
        error: function() {
            document.getElementById("error-tirada-panel").textContent = "Error de conexion";
        }
    });
}

// Polling jugador — comprueba si hay tirada pendiente
function comprobarTiradaPendiente() {
    $.ajax({
        url: "../php/comprobarTirada.php",
        method: "POST",
        data: { id_partida: id_partida },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            var btnTirada = document.getElementById("btn-tirada");
            if (res.estado == "pendiente") {
                // Habilitar boton con info de la tirada
                btnTirada.disabled = false;
                btnTirada.textContent = "[DADO] Tirar " + res.dado.toUpperCase();
                if (res.caracteristica) {
                    btnTirada.textContent += " (" + res.caracteristica + ")";
                }
                btnTirada.dataset.tipo = res.tipo;
                btnTirada.dataset.dado = res.dado;
                btnTirada.style.borderColor = "var(--gold)";
                btnTirada.style.color = "var(--gold)";
            } else {
                // Deshabilitar boton
                btnTirada.disabled = true;
                btnTirada.textContent = "[DADO] Esperando tirada...";
                btnTirada.style.borderColor = "";
                btnTirada.style.color = "";
            }
        },
        error: function() { console.log("Error al comprobar tirada"); }
    });
}

function realizarTirada() {
    // Si hay ficha seleccionada comprobar rango de ataque
    var btnTirada = document.getElementById("btn-tirada");
    if (fichaSeleccionada && btnTirada.dataset.tipo == "ataque") {
        var rango = parseInt(fichaSeleccionada.rango_ataque) || 1;
        var hayEnemigoEnRango = fichasCombate.some(function(f) {
            var dist = Math.abs(f.x - fichaSeleccionada.x) + Math.abs(f.y - fichaSeleccionada.y);
            return f.tipo == "enemigo" && f.activo == 1 && dist <= rango;
        });
        if (!hayEnemigoEnRango) {
            alert("No hay ningun enemigo en tu rango de ataque (" + rango + " casillas)");
            return;
        }
    }

    $.ajax({
        url: "../php/realizarTirada.php",
        method: "POST",
        data: { id_partida: id_partida },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok") {
                mostrarMensajes();
                // Si era iniciativa mostrar el panel automaticamente
                var tipoTirada = document.getElementById("btn-tirada").dataset.tipo;
                if (tipoTirada == "iniciativa") {
                    setTimeout(mostrarIniciativa, 1000); // esperar 1s para que el PHP procese
                }
                // Deshabilitar boton y mostrar mensaje
                var btn = document.getElementById("btn-tirada");
                btn.disabled = true;
                btn.textContent = "[DADO] Ya has tirado";
                btn.style.borderColor = "var(--success)";
                btn.style.color = "var(--success)";
                // Volver al estado normal despues de 3 segundos
                setTimeout(function() {
                    btn.textContent = "[DADO] Esperando tirada...";
                    btn.style.borderColor = "";
                    btn.style.color = "";
                }, 3000);
            } else if (res.estado == "error") {
                alert(res.mensaje);
            }
        },
        error: function() { console.log("Error al realizar tirada"); }
    });
}

function mostrarIniciativa() {
    $.ajax({
        url: "../php/obtenerIniciativa.php",
        method: "POST",
        data: { id_partida: id_partida },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok" && res.iniciativa.length > 0) {
                var html = "";
        // Ordenar por resultado
                res.iniciativa.sort(function(a,b){ return b.resultado - a.resultado; });
                res.iniciativa.forEach(function(j, i) {
                    var color = j.es_enemigo == 1 ? "#c84a4a" : "var(--gold)";
                    var icono = j.es_enemigo == 1 ? "[E]" : "[J]";
                    html += "<div class='inventario-item'>";
                    html += "<span style='color:" + color + ";'>" + (i+1) + ". " + icono + " " + j.nombre + "</span>";
                    html += "<span style='color:" + color + ";font-family:Cinzel,serif;'>" + j.resultado + "</span>";
                    html += "</div>";
                });
                document.getElementById("lista-iniciativa").innerHTML = html;
                document.getElementById("panel-iniciativa").style.display = "flex";
                document.getElementById("btn-terminar-combate").style.display = "flex";
            }
        },
        error: function() { console.log("Error al obtener iniciativa"); }
    });
}

function cerrarIniciativa() {
    document.getElementById("panel-iniciativa").style.display = "none";
}

function terminarCombate() {
    if (!confirm("¿Seguro que quieres terminar el combate? Se limpiará el orden de iniciativa.")) return;

    $.ajax({
        url: "../php/terminarCombate.php",
        method: "POST",
        data: { id_partida: id_partida },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok") {
                // Ocultar boton terminar combate
                document.getElementById("btn-terminar-combate").style.display = "none";
                mostrarMensajes();
            } else {
                alert(res.mensaje);
            }
        },
        error: function() {
            alert("Error de conexion al terminar el combate");
        }
    });
}


// ════════════════════════════════════════
// CODIGO DE LA PARTIDA (solo master)
// ════════════════════════════════════════

function cargarCodigoPartida() {
    $.ajax({
        url: "../php/obtenerMapa.php",
        method: "POST",
        data: { id_partida: id_partida },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok" && res.codigo_acceso) {
                var codigoEl = document.getElementById("codigo-partida");
                if (codigoEl) {
                    codigoEl.style.display = "inline-block";
                    codigoEl.textContent = res.codigo_acceso;
                    codigoEl.title = "Codigo de acceso: " + res.codigo_acceso;
                }
            }
        },
        error: function() { console.log("Error al cargar codigo"); }
    });
}

// ════════════════════════════════════════
// MAPA DE COMBATE
// ════════════════════════════════════════

var fichaSeleccionada = null;
var fichasCombate = [];
var esMasterCombate = false;
var pollingCombate = null;
var CELDAS = 15;
var TAMCELDA = 40; // pixels por celda
var turnoActual = null; // id_usuario del jugador con el turno
var miIdUsuario = null; // id del usuario actual

function toggleMapaCombate() {
    var overlay = document.getElementById("mapa-combate-overlay");
    if (overlay.classList.contains("mapa-combate-visible")) {
        cerrarMapaCombate();
    } else {
        abrirMapaCombate();
    }
}

function iniciarCombate() {
    $.ajax({
        url: "../php/iniciarCombate.php",
        method: "POST",
        data: { id_partida: id_partida },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok") {
                // Activar iniciativa automaticamente
                $.ajax({
                    url: "../php/activarTirada.php",
                    method: "POST",
                    data: { id_partida: id_partida, tipo: "iniciativa", dado: "d20", id_objetivo: null },
                    success: function() {
                        mostrarMensajes();
                        var btnMaster = document.getElementById("btn-ver-mapa-master");
                        if (btnMaster) btnMaster.style.display = "flex";
                        var btnJugador = document.getElementById("btn-ver-mapa-combate");
                        if (btnJugador) btnJugador.style.display = "flex";
                        // Mostrar btn siguiente turno al master
                        var btnTurno = document.getElementById("btn-siguiente-turno");
                        if (btnTurno) btnTurno.style.display = "flex";
                    }
                });
            } else {
                alert(res.mensaje);
            }
        },
        error: function() { alert("Error al iniciar el combate"); }
    });
}

function abrirMapaCombate() {
    var overlay = document.getElementById("mapa-combate-overlay");
    overlay.classList.remove("mapa-combate-hidden");
    overlay.classList.add("mapa-combate-visible");
    esMasterCombate = document.getElementById("acciones-master").style.display != "none";
    if (esMasterCombate) {
        document.getElementById("btn-fin-combate").style.display = "block";
    }
    if (pollingCombate) clearInterval(pollingCombate);
    cargarMapaCombate();
    pollingCombate = setInterval(cargarMapaCombate, 8000);
}

function cerrarMapaCombate() {
    var overlay = document.getElementById("mapa-combate-overlay");
    overlay.classList.remove("mapa-combate-visible");
    overlay.classList.add("mapa-combate-hidden");
    if (pollingCombate) clearInterval(pollingCombate);
    fichaSeleccionada = null;
}

function siguienteTurno() {
    $.ajax({
        url: "../php/siguienteTurno.php",
        method: "POST",
        data: { id_partida: id_partida },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok") {
                turnoActual = res.id_usuario;
                mostrarMensajes();
                cargarMapaCombate();
            } else {
                alert(res.mensaje);
            }
        },
        error: function() { alert("Error al pasar el turno"); }
    });
}

function finalizarCombate() {
    if (!confirm("¿Seguro que quieres terminar el combate?")) return;
    $.ajax({
        url: "../php/terminarCombate.php",
        method: "POST",
        data: { id_partida: id_partida },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok") {
                cerrarMapaCombate();
                mostrarMensajes();
                document.getElementById("btn-terminar-combate").style.display = "none";
                var btnTurno = document.getElementById("btn-siguiente-turno");
                if (btnTurno) btnTurno.style.display = "none";
            }
        },
        error: function() { alert("Error al terminar el combate"); }
    });
}

function cargarMapaCombate() {
    // Solo ejecutar si el mapa está abierto
    var overlay = document.getElementById("mapa-combate-overlay");
    if (!overlay || !overlay.classList.contains("mapa-combate-visible")) return;

    $.ajax({
        url: "../php/obtenerMapaCombate.php",
        method: "POST",
        data: { id_partida: id_partida },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok") {
                fichasCombate = res.fichas;
                // Sincronizar turno actual desde el mapa
                if (res.turno_actual) turnoActual = res.turno_actual;
                dibujarMapa();
                actualizarLeyenda();
            } else if (res.estado == "sin_combate") {
                cerrarMapaCombate();
            }
        },
        error: function() { console.log("Error al cargar mapa de combate"); }
    });
}


function mostrarPanelVida(ficha) {
    document.getElementById("panel-vida-nombre").textContent = ficha.nombre;
    document.getElementById("panel-vida-actual").textContent = ficha.vida_actual + "/" + ficha.vida_maxima;
    document.getElementById("panel-vida-id").value = ficha.id;
    document.getElementById("panel-vida-nombre-hidden").value = ficha.nombre;
    document.getElementById("input-dano").value = "";
    document.getElementById("input-curacion").value = "";
    document.getElementById("input-motivo-dado").value = "";
    document.getElementById("panel-vida-combate").style.display = "block";
}

function cerrarPanelVida() {
    document.getElementById("panel-vida-combate").style.display = "none";
}

function tirarDadoEnemigo() {
    var caras   = document.getElementById("select-dado-enemigo").value;
    var motivo  = document.getElementById("input-motivo-dado").value || "tirada";
    var nombre  = document.getElementById("panel-vida-nombre-hidden").value;
    var resultado = Math.floor(Math.random() * parseInt(caras)) + 1;
    var msg = "[DADO] " + nombre + " - " + motivo + ": d" + caras + "(" + resultado + ") = " + resultado;

    $.ajax({
        url: "../php/enviarMensaje.php",
        method: "POST",
        data: { id_partida: id_partida, mensaje: msg, tipo: "tirada" },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok") {
                mostrarMensajes();
                document.getElementById("input-motivo-dado").value = "";
            }
        },
        error: function() { console.log("Error al tirar dado enemigo"); }
    });
}

function aplicarDano() {
    var id_ficha  = document.getElementById("panel-vida-id").value;
    var dano      = document.getElementById("input-dano").value || 0;
    var curacion  = document.getElementById("input-curacion").value || 0;

    if (dano == 0 && curacion == 0) return;

    $.ajax({
        url: "../php/actualizarVidaCombate.php",
        method: "POST",
        data: { id_partida: id_partida, id_ficha: id_ficha, dano: dano, curacion: curacion },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok") {
                cerrarPanelVida();
                fichaSeleccionada = null;
                mostrarMensajes();
                cargarMapaCombate();
            } else {
                alert(res.mensaje);
            }
        },
        error: function() { alert("Error de conexion"); }
    });
}

function dibujarMapa() {
    var canvas = document.getElementById("canvas-combate");
    if (!canvas) return;
    var ctx = canvas.getContext("2d");
    var T = TAMCELDA;

    canvas.width = CELDAS * T;
    canvas.height = CELDAS * T;

    // Fondo
    ctx.fillStyle = "#0F0D0A";
    ctx.fillRect(0, 0, canvas.width, canvas.height);

    // Cuadrícula
    ctx.strokeStyle = "rgba(201,168,76,0.15)";
    ctx.lineWidth = 0.5;
    for (var i = 0; i <= CELDAS; i++) {
        ctx.beginPath();
        ctx.moveTo(i * T, 0);
        ctx.lineTo(i * T, canvas.height);
        ctx.stroke();
        ctx.beginPath();
        ctx.moveTo(0, i * T);
        ctx.lineTo(canvas.width, i * T);
        ctx.stroke();
    }

    // Zonas de color
    ctx.fillStyle = "rgba(74,200,122,0.05)";
    ctx.fillRect(0, 11 * T, canvas.width, 4 * T);
    ctx.fillStyle = "rgba(200,74,74,0.05)";
    ctx.fillRect(0, 0, canvas.width, 4 * T);

    // Mostrar rango de movimiento de la ficha seleccionada (azul suave)
    if (fichaSeleccionada && fichaSeleccionada.velocidad) {
        var maxMov = Math.floor(fichaSeleccionada.velocidad / 5);
        for (var cy = 0; cy < CELDAS; cy++) {
            for (var cx = 0; cx < CELDAS; cx++) {
                var dx2 = Math.abs(cx - fichaSeleccionada.x);
                var dy2 = Math.abs(cy - fichaSeleccionada.y);
                var distMov = Math.max(dx2, dy2);
                if (distMov > 0 && distMov <= maxMov) {
                    var ocupada2 = fichasCombate.some(function(f) { return f.x == cx && f.y == cy; });
                    if (!ocupada2) {
                        ctx.fillStyle = "rgba(74,122,200,0.12)";
                        ctx.fillRect(cx * T + 1, cy * T + 1, T - 2, T - 2);
                    }
                }
            }
        }
    }

    // Mostrar rango de ataque de la ficha seleccionada
    if (fichaSeleccionada && fichaSeleccionada.rango_ataque) {
        var rango = parseInt(fichaSeleccionada.rango_ataque);
        var fx = fichaSeleccionada.x;
        var fy = fichaSeleccionada.y;
        for (var cy = 0; cy < CELDAS; cy++) {
            for (var cx = 0; cx < CELDAS; cx++) {
                var dist = Math.abs(cx - fx) + Math.abs(cy - fy);
                if (dist <= rango && dist > 0) {
                    // Comprobar si hay enemigo en esa casilla
                    var hayEnemigo = fichasCombate.some(function(f) {
                        return f.x == cx && f.y == cy && f.tipo == "enemigo" && f.activo == 1;
                    });
                    ctx.fillStyle = hayEnemigo 
                        ? "rgba(200,74,74,0.35)"   // rojo si hay enemigo en rango
                        : "rgba(74,200,122,0.08)"; // verde sutil para casillas alcanzables
                    ctx.fillRect(cx * T + 1, cy * T + 1, T - 2, T - 2);
                }
            }
        }
    }

    // Dibujar fichas
    fichasCombate.forEach(function(ficha) {
        var x = ficha.x * T;
        var y = ficha.y * T;
        var seleccionada = fichaSeleccionada && fichaSeleccionada.id == ficha.id;

        // Resaltar turno activo
        var esTurno = turnoActual && ficha.id_referencia == turnoActual && ficha.tipo == "jugador";
        if (esTurno) {
            ctx.shadowColor = "#FFFFFF";
            ctx.shadowBlur = 16;
        } else if (seleccionada) {
            ctx.shadowColor = ficha.color;
            ctx.shadowBlur = 12;
        }

        // Circulo de la ficha
        ctx.beginPath();
        ctx.arc(x + T/2, y + T/2, T/2 - 3, 0, Math.PI * 2);
        ctx.fillStyle = ficha.color;
        ctx.fill();

        // Borde
        ctx.strokeStyle = seleccionada ? "#FFFFFF" : "rgba(0,0,0,0.5)";
        ctx.lineWidth = seleccionada ? 2 : 1;
        ctx.stroke();

        ctx.shadowBlur = 0;

        // Imagen o inicial
        if (ficha.imagen) {
            var img = new Image();
            img.src = ficha.imagen;
            // Dibujar imagen circular
            ctx.save();
            ctx.beginPath();
            ctx.arc(x + T/2, y + T/2, T/2 - 3, 0, Math.PI * 2);
            ctx.clip();
            ctx.drawImage(img, x + 3, y + 3, T - 6, T - 6);
            ctx.restore();
        } else {
            ctx.fillStyle = "#000000";
            ctx.font = "bold " + (T * 0.4) + "px Georgia";
            ctx.textAlign = "center";
            ctx.textBaseline = "middle";
            ctx.fillText(ficha.inicial, x + T/2, y + T/2);
        }

        // Barra de vida pequeña debajo
        if (ficha.vida_maxima > 0) {
            var pct = ficha.vida_actual / ficha.vida_maxima;
            var barW = T - 6;
            ctx.fillStyle = "#333";
            ctx.fillRect(x + 3, y + T - 6, barW, 3);
            ctx.fillStyle = pct > 0.5 ? "#4AC87A" : pct > 0.25 ? "#C8A44A" : "#C84A4A";
            ctx.fillRect(x + 3, y + T - 6, barW * pct, 3);
        }
    });
}

function actualizarLeyenda() {
    var html = "";
    fichasCombate.forEach(function(f) {
        html += "<span style='display:flex; align-items:center; gap:4px; font-family:Calibri; font-size:11px; color:#8a7d5a;'>" +
                "<span style='width:12px; height:12px; border-radius:50%; background:" + f.color + "; display:inline-block;'></span>" +
                f.nombre + " (" + f.vida_actual + "/" + f.vida_maxima + ")" +
                "</span>";
    });
    document.getElementById("leyenda-combate").innerHTML = html;
}

// Click en el canvas
document.addEventListener("DOMContentLoaded", function() {
    var canvas = document.getElementById("canvas-combate");
    if (!canvas) return;

    canvas.addEventListener("click", function(e) {
        var rect = canvas.getBoundingClientRect();
        var scaleX = canvas.width / rect.width;
        var scaleY = canvas.height / rect.height;
        var mouseX = (e.clientX - rect.left) * scaleX;
        var mouseY = (e.clientY - rect.top) * scaleY;
        var celdaX = Math.floor(mouseX / TAMCELDA);
        var celdaY = Math.floor(mouseY / TAMCELDA);

        // Buscar si hay ficha en esa celda
        var fichaEnCelda = null;
        fichasCombate.forEach(function(f) {
            if (f.x == celdaX && f.y == celdaY) fichaEnCelda = f;
        });

        if (fichaEnCelda) {
            var esMia = fichaEnCelda.tipo == "jugador" && String(fichaEnCelda.id_referencia) == String(miIdUsuario);
            var puedeMover = esMasterCombate ? fichaEnCelda.tipo == "enemigo" : esMia;
            if (puedeMover) {
                fichaSeleccionada = fichaEnCelda;
                document.getElementById("info-ficha").textContent =
                    "Seleccionado: " + fichaEnCelda.nombre + " — Vida: " + fichaEnCelda.vida_actual + "/" + fichaEnCelda.vida_maxima + " — Vel: " + Math.floor(fichaEnCelda.velocidad/5) + " casillas — Rango: " + fichaEnCelda.rango_ataque + " casillas";
                if (esMasterCombate) mostrarPanelVida(fichaEnCelda);
                dibujarMapa();
            }
        } else if (fichaSeleccionada) {
            // Validar distancia antes de mover (Chebyshev)
            var dx = Math.abs(celdaX - fichaSeleccionada.x);
            var dy = Math.abs(celdaY - fichaSeleccionada.y);
            var distancia = Math.max(dx, dy);
            var maxCasillas = Math.floor(fichaSeleccionada.velocidad / 5);

            if (!esMasterCombate && distancia > maxCasillas) {
                document.getElementById("info-ficha").textContent = 
                    "No puedes moverte " + distancia + " casillas — máximo " + maxCasillas;
                return;
            }

            // Mover ficha seleccionada
            $.ajax({
                url: "../php/moverFicha.php",
                method: "POST",
                data: { id_partida: id_partida, id_ficha: fichaSeleccionada.id, x: celdaX, y: celdaY },
                success: function(respuesta) {
                    var res = JSON.parse(respuesta);
                    if (res.estado == "ok") {
                        fichaSeleccionada.x = res.x;
                        fichaSeleccionada.y = res.y;
                        fichaSeleccionada = null;
                        document.getElementById("info-ficha").textContent = "";
                        cargarMapaCombate();
                    } else {
                        document.getElementById("info-ficha").textContent = "Error: " + res.mensaje;
                    }
                },
                error: function() {
                    document.getElementById("info-ficha").textContent = "Error de conexion";
                }
            });
        }
    });
});

// ════════════════════════════════════════
// HECHIZOS
// ════════════════════════════════════════

function cargarHechizos(id_personaje, id_clase) {
    $.ajax({
        url: "../php/obtenerHechizos.php",
        method: "POST",
        data: { id_partida: id_partida },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok") {

                // Mostrar hechizos aprendidos
                var htmlAprendidos = "";
                if (res.aprendidos.length == 0) {
                    htmlAprendidos = "<p style='color:var(--text-muted); font-style:italic;'>Sin hechizos aprendidos</p>";
                } else {
                    res.aprendidos.forEach(function(h) {
                        var nivel = h.nivel_hechizo == 0 ? "Truco" : "Niv." + h.nivel_hechizo;
                        htmlAprendidos += "<div class='inventario-item'>";
                        htmlAprendidos += "<span>" + h.nombre + "</span>";
                        htmlAprendidos += "<span style='color:var(--text-muted); font-size:11px;'>" + nivel + " - " + h.escuela + "</span>";
                        htmlAprendidos += "</div>";
                    });
                }
                document.getElementById("ficha-hechizos").innerHTML = htmlAprendidos;

                // Rellenar select de hechizos disponibles no aprendidos
                var select = document.getElementById("select-hechizo");
                select.innerHTML = "<option disabled selected>Aprender un hechizo...</option>";
                res.disponibles.forEach(function(h) {
                    if (!h.aprendido) {
                        var nivel = h.nivel_hechizo == 0 ? "Truco" : "Niv." + h.nivel_hechizo;
                        select.innerHTML += "<option value='" + h.id_hechizo + "'>" + h.nombre + " (" + nivel + ")</option>";
                    }
                });
            }
        },
        error: function() { console.log("Error al cargar hechizos"); }
    });
}

function aprenderHechizo() {
    var id_hechizo   = document.getElementById("select-hechizo").value;
    var id_personaje = document.getElementById("ficha-id-personaje").value;
    document.getElementById("error-hechizo").textContent = "";

    if (!id_hechizo || id_hechizo == "") {
        document.getElementById("error-hechizo").textContent = "Elige un hechizo";
        return;
    }

    $.ajax({
        url: "../php/aprenderHechizo.php",
        method: "POST",
        data: { id_partida: id_partida, id_hechizo: id_hechizo, id_personaje: id_personaje },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok") {
                document.getElementById("error-hechizo").textContent = "";
                cargarHechizos(id_personaje);
            } else {
                document.getElementById("error-hechizo").textContent = res.mensaje;
            }
        },
        error: function() {
            document.getElementById("error-hechizo").textContent = "Error de conexion";
        }
    });
}

// ════════════════════════════════════════
// IMAGEN DEL PERSONAJE
// ════════════════════════════════════════

function subirImagenPersonaje() {
    var archivo = document.getElementById("input-imagen-personaje").files[0];
    if (!archivo) { alert("Selecciona una imagen primero"); return; }

    var formData = new FormData();
    formData.append("imagen", archivo);
    formData.append("id_partida", id_partida);

    $.ajax({
        url: "../php/subirImagenPersonaje.php",
        method: "POST",
        data: formData,
        processData: false,
        contentType: false,
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok") {
                document.getElementById("ficha-avatar-img").src = res.imagen;
                document.getElementById("ficha-avatar-img").style.display = "block";
                document.getElementById("ficha-avatar-inicial").style.display = "none";
            } else {
                alert(res.mensaje);
            }
        },
        error: function() { alert("Error al subir la imagen"); }
    });
}

// ════════════════════════════════════════
// DAR EXPERIENCIA
// ════════════════════════════════════════

function abrirXP() {
    document.getElementById("panel-xp").style.display = "flex";
    document.getElementById("xp-input").value = "";
    document.getElementById("error-xp").textContent = "";
}

function cerrarXP() {
    document.getElementById("panel-xp").style.display = "none";
    document.getElementById("error-xp").textContent = "";
}

function darExperiencia() {
    var xp = document.getElementById("xp-input").value;
    document.getElementById("error-xp").textContent = "";

    if (!xp || xp <= 0) {
        document.getElementById("error-xp").textContent = "Introduce una cantidad valida de XP";
        return;
    }

    $.ajax({
        url: "../php/darExperiencia.php",
        method: "POST",
        data: { id_partida: id_partida, xp: xp },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok") {
                cerrarXP();
                mostrarMensajes();
                // Mostrar alerta si alguno subio de nivel
                if (res.subidas_nivel.length > 0) {
                    alert(res.subidas_nivel.join("\n"));
                }
            } else {
                document.getElementById("error-xp").textContent = res.mensaje;
            }
        },
        error: function() {
            document.getElementById("error-xp").textContent = "Error de conexion con el servidor";
        }
    });
}

// ════════════════════════════════════════
// EXPULSAR JUGADOR
// ════════════════════════════════════════

var jugadoresData = {};

function tirarDado() {
    $.ajax({
        url: "../php/realizarTirada.php",
        method: "POST",
        data: { id_partida: id_partida },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok") {
                mostrarMensajes();
                // Deshabilitar boton hasta nueva tirada
                document.getElementById("btn-tirada").disabled = true;
            } else {
                alert(res.mensaje);
            }
        },
        error: function() {
            console.log("Error al realizar tirada");
        }
    });
}


// ════════════════════════════════════════
// EXPULSAR JUGADOR
// ════════════════════════════════════════

var jugadoresData = {};

function abrirExpulsar() {
    document.getElementById("panel-expulsar").style.display = "flex";
    document.getElementById("error-expulsar").textContent = "";
    cargarJugadoresExpulsar();
}

function cerrarExpulsar() {
    document.getElementById("panel-expulsar").style.display = "none";
    document.getElementById("error-expulsar").textContent = "";
}

function cargarJugadoresExpulsar() {
    $.ajax({
        url: "../php/obtenerJugadores.php",
        method: "POST",
        data: { id_partida: id_partida },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok") {
                var select = document.getElementById("select-expulsar");
                select.innerHTML = "<option disabled selected>Elige un jugador...</option>";
                jugadoresData = {};
                res.jugadores.forEach(function(j) {
                    if (j.tipo_jugador != "master") {
                        select.innerHTML += "<option value='" + j.id_usuario + "'>" + j.nombre + "</option>";
                        jugadoresData[j.id_usuario] = j;
                    }
                });
                if (Object.keys(jugadoresData).length == 0) {
                    select.innerHTML = "<option disabled selected>No hay jugadores en la partida</option>";
                }
            }
        },
        error: function() { console.log("Error al cargar jugadores"); }
    });
}

function expulsarJugador() {
    var id_usuario = document.getElementById("select-expulsar").value;
    if (!id_usuario || id_usuario == "") {
        document.getElementById("error-expulsar").textContent = "Elige un jugador";
        return;
    }

    $.ajax({
        url: "../php/expulsarJugador.php",
        method: "POST",
        data: { id_partida: id_partida, id_usuario: id_usuario },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok") {
                cerrarExpulsar();
                mostrarJugadores();
                mostrarMensajes();
            } else {
                document.getElementById("error-expulsar").textContent = res.mensaje;
            }
        },
        error: function() {
            document.getElementById("error-expulsar").textContent = "Error de conexion";
        }
    });
}

// ════════════════════════════════════════
// ABANDONAR PARTIDA (jugador)
// ════════════════════════════════════════

function abandonarPartida() {
    if (confirm("¿Seguro que quieres abandonar la partida?")) {
        $.ajax({
            url: "../php/abandonarPartida.php",
            method: "POST",
            data: { id_partida: id_partida },
            success: function() {
                window.location.href = "registroPartidas.html";
            },
            error: function() {
                window.location.href = "registroPartidas.html";
            }
        });
    }
}

// ════════════════════════════════════════
// FICHA DEL PERSONAJE
// ════════════════════════════════════════

function abrirFicha() {
    $.ajax({
        url: "../php/obtenerPersonaje.php",
        method: "POST",
        data: { id_partida: id_partida },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok") {
                mostrarFicha(res.personaje, res.inventario);
                document.getElementById("panel-ficha").style.display = "flex";
            }
        },
        error: function() {
            console.log("Error al obtener la ficha");
        }
    });
}

function mostrarFicha(p, inventario) {
    document.getElementById("ficha-nombre").textContent    = p.nombre;
    document.getElementById("ficha-raza").textContent      = p.nombre_raza;
    document.getElementById("ficha-clase").textContent     = p.nombre_clase;
    document.getElementById("ficha-nivel").textContent     = p.nivel;
    document.getElementById("ficha-fuerza").textContent    = p.fuerza;
    document.getElementById("ficha-destreza").textContent  = p.destreza;
    document.getElementById("ficha-constitucion").textContent = p.constitucion;
    document.getElementById("ficha-inteligencia").textContent = p.inteligencia;
    document.getElementById("ficha-sabiduria").textContent  = p.sabiduria;
    document.getElementById("ficha-carisma").textContent    = p.carisma;
    document.getElementById("ficha-vida").textContent      = p.vida_actual + " / " + p.vida_maxima;
    document.getElementById("ficha-ca").textContent        = p.clase_armadura;
    document.getElementById("ficha-velocidad").textContent = p.velocidad + " pies";
    document.getElementById("ficha-vida-input").value      = p.vida_actual;
    document.getElementById("ficha-id-personaje").value    = p.id_personaje;

    // Mostrar imagen del personaje si existe
    if (p.imagen) {
        document.getElementById("ficha-avatar-img").src = "data:" + p.tipo_mimo + ";base64," + p.imagen;
        document.getElementById("ficha-avatar-img").style.display = "block";
        document.getElementById("ficha-avatar-inicial").style.display = "none";
    } else {
        document.getElementById("ficha-avatar-inicial").textContent = p.nombre ? p.nombre.charAt(0).toUpperCase() : "?";
        document.getElementById("ficha-avatar-img").style.display = "none";
        document.getElementById("ficha-avatar-inicial").style.display = "block";
    }

    // Mostrar u ocultar seccion de hechizos segun clase
    var clasesConMagia = [2, 3, 4, 7, 8, 10, 11, 12, 13];
    if (clasesConMagia.includes(parseInt(p.id_clase))) {
        document.getElementById("seccion-hechizos").style.display = "block";
        cargarHechizos(p.id_personaje, p.id_clase);
    } else {
        document.getElementById("seccion-hechizos").style.display = "none";
    }

    // Inventario
    var html = "";
    if (inventario.length == 0) {
        html = "<p style='color:var(--text-muted); font-style:italic;'>Sin objetos</p>";
    } else {
        inventario.forEach(function(obj) {
            html += "<div class='inventario-item' style='gap:6px;'>";
            html += "<span style='flex:1;'>" + obj.nombre + "</span>";
            html += "<span style='color:var(--text-muted); min-width:24px; text-align:center;'>x" + obj.cantidad + "</span>";
            html += "<button onclick=\"usarObjeto(" + obj.id_objeto + ", 'usar')\" style='background:rgba(74,200,122,0.15); border:1px solid #4ac87a; border-radius:3px; padding:2px 6px; color:#4ac87a; font-family:Cinzel,serif; font-size:8px; cursor:pointer;'>USAR</button>";
            html += "<button onclick=\"usarObjeto(" + obj.id_objeto + ", 'quitar')\" style='background:rgba(200,74,74,0.15); border:1px solid #c84a4a; border-radius:3px; padding:2px 6px; color:#c84a4a; font-family:Cinzel,serif; font-size:8px; cursor:pointer;'>X</button>";
            html += "</div>";
        });
    }
    document.getElementById("ficha-inventario").innerHTML = html;
}

function usarObjeto(id_objeto, accion) {
    $.ajax({
        url: "../php/usarObjeto.php",
        method: "POST",
        data: { id_partida: id_partida, id_objeto: id_objeto, accion: accion },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok") {
                // Recargar ficha
                abrirFicha();
                if (accion == "usar") mostrarMensajes();
            } else {
                alert(res.mensaje);
            }
        },
        error: function() { alert("Error al usar el objeto"); }
    });
}

function cerrarFicha() {
    document.getElementById("panel-ficha").style.display = "none";
}

function actualizarVida() {
    var vida_actual  = document.getElementById("ficha-vida-input").value;
    var id_personaje = document.getElementById("ficha-id-personaje").value;

    $.ajax({
        url: "../php/actualizarVida.php",
        method: "POST",
        data: { id_partida: id_partida, id_personaje: id_personaje, vida_actual: vida_actual },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok") {
                document.getElementById("ficha-vida").textContent = res.vida_actual + " / " + document.getElementById("ficha-vida").textContent.split("/")[1].trim();
            }
        },
        error: function() { console.log("Error al actualizar vida"); }
    });
}

function añadirObjeto() {
    var nombre   = document.getElementById("nuevo-objeto-nombre").value;
    var cantidad = document.getElementById("nuevo-objeto-cantidad").value || 1;
    var id_personaje = document.getElementById("ficha-id-personaje").value;

    if (nombre == "") return;

    $.ajax({
        url: "../php/añadirObjeto.php",
        method: "POST",
        data: { id_personaje: id_personaje, nombre: nombre, cantidad: cantidad },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok") {
                document.getElementById("nuevo-objeto-nombre").value = "";
                document.getElementById("nuevo-objeto-cantidad").value = "1";
                abrirFicha();
            }
        },
        error: function() { console.log("Error al añadir objeto"); }
    });
}
