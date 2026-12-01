document.addEventListener("DOMContentLoaded", inicio);

var fuerza;
var destreza;
var constitucion;
var inteligencia;
var sabiduria;
var carisma;

var id_partida = new URLSearchParams(window.location.search).get("id");
var tiradas_realizadas = false; // flag para saber si ya se tiraron los dados

var armasPorClase = {
    1:  { opciones: ["Hacha grande", "Dos hachas de mano"] },
    2:  { opciones: ["Estoque", "Espada larga", "Hacha de mano"] },
    3:  { opciones: ["Maza", "Martillo de guerra"] },
    4:  { opciones: ["Cimitarra", "Hacha de mano"] },
    5:  { opciones: ["Espada larga", "Hacha de guerra", "Mayal"] },
    6:  { opciones: ["Espada corta", "Daga"] },
    7:  { opciones: ["Espada larga", "Mayal", "Hacha de guerra"] },
    8:  { opciones: ["Espada corta", "Dos dagas", "Hacha de mano"] },
    9:  { opciones: ["Espada corta", "Espada larga", "Arco corto"] },
    10: { opciones: ["Vara arcana", "Daga"] },
    11: { opciones: ["Ballesta ligera", "Daga"] },
    12: { opciones: ["Baston", "Daga"] },
    13: { opciones: ["Martillo de guerra", "Ballesta de mano"] }
};

function inicio() {
    // Comprobar que viene el id_partida en la URL
    if (!id_partida) {
        window.location.href = "registroPartidas.html";
        return;
    }

    cargarCatalogos(function() {
        document.getElementById('btn-tirar').addEventListener('click', tiradas);
        document.getElementById("btn-crear").addEventListener("click", crearPersonaje);
        document.getElementById("id_raza").addEventListener("change", estadistaca);
        document.getElementById("id_clase").addEventListener("change", cambiarClase);
        document.querySelector(".btn-secondary").addEventListener("click", cancelarPersonaje);
    });
}

function cancelarPersonaje() {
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

function cambiarClase() {
    var clase = document.getElementById("id_clase").value;

    if (clase != "") estadistaca();

    var selectArma = document.getElementById("select-arma");
    selectArma.innerHTML = "<option disabled selected>Elige tu arma...</option>";

    if (armasPorClase[clase]) {
        armasPorClase[clase].opciones.forEach(function(arma) {
            selectArma.innerHTML += "<option value='" + arma + "'>" + arma + "</option>";
        });
        document.getElementById("campo-arma").style.display = "block";
    } else {
        document.getElementById("campo-arma").style.display = "none";
    }
}

function crearPersonaje() {
    var nombre        = document.getElementById("nombre").value;
    var raza          = document.getElementById("id_raza").value;
    var clase         = document.getElementById("id_clase").value;
    var trasfondo     = document.getElementById("id_trasfondo").value;
    var alineamiento  = document.getElementById("id_alineamiento").value;
    var arma          = document.getElementById("select-arma").value;
    var clase_armadura = document.getElementById("clase_armadura").value;
    var vida_maxima   = document.getElementById("vida_maxima").value;
    var velocidad     = document.getElementById("velocidad").value;

    // Limpiar errores
    document.getElementById("errorNombre").textContent = "";
    document.getElementById("errorArma").textContent   = "";
    document.getElementById("error-msg").textContent   = "";

    // Validaciones
    if (nombre == "") {
        document.getElementById("errorNombre").textContent = "El nombre es obligatorio";
        return;
    }
    if (raza == "" || clase == "") {
        document.getElementById("error-msg").textContent = "Elige raza y clase";
        return;
    }
    if (arma == "" || arma == null) {
        document.getElementById("errorArma").textContent = "Elige tu arma inicial";
        return;
    }
    if (fuerza === undefined) {
        document.getElementById("error-msg").textContent = "Debes tirar los dados primero";
        return;
    }

    $.ajax({
        url: "../php/crearPersonaje.php",
        method: "POST",
        data: {
            id_partida:      id_partida,
            nombre:          nombre,
            id_raza:         raza,
            id_clase:        clase,
            id_trasfondo:    trasfondo,
            id_alineamiento: alineamiento,
            arma:            arma,
            fuerza:          fuerza,
            destreza:        destreza,
            constitucion:    constitucion,
            inteligencia:    inteligencia,
            sabiduria:       sabiduria,
            carisma:         carisma,
            clase_armadura:  clase_armadura,
            vida_maxima:     vida_maxima,
            velocidad:       velocidad
        },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok") {
                window.location.href = "partida.html?id=" + id_partida;
            } else if (res.estado == "ya_existe") {
                document.getElementById("error-msg").textContent = "Ya tienes un personaje en esta partida";
            } else {
                document.getElementById("error-msg").textContent = "Error al crear el personaje";
            }
        },
        error: function() {
            document.getElementById("error-msg").textContent = "Error de conexión con el servidor";
        }
    });
}

function tiradas() {
    var raza  = document.getElementById("id_raza").value;
    var clase = document.getElementById("id_clase").value;

    document.getElementById("errorTirada").textContent = "";

    var bonosRaza = {
        1:  { fuerza:1, destreza:1, constitucion:1, inteligencia:1, sabiduria:1, carisma:1 },
        2:  { destreza:2, sabiduria:1 },
        3:  { destreza:2, inteligencia:1 },
        4:  { destreza:2, carisma:1 },
        5:  { constitucion:2, sabiduria:1 },
        6:  { fuerza:2, constitucion:2 },
        7:  { destreza:2, carisma:1 },
        8:  { destreza:2, constitucion:1 },
        9:  { inteligencia:2, constitucion:1 },
        10: { inteligencia:2, destreza:1 },
        11: { carisma:2, fuerza:1, destreza:1 },
        12: { fuerza:2, constitucion:1 },
        13: { carisma:2, inteligencia:1 },
        14: { fuerza:2, carisma:1 },
        15: { carisma:2, sabiduria:1 },
        16: { sabiduria:2, fuerza:1 },
        17: { fuerza:2, constitucion:1 },
        18: { destreza:2, carisma:1 },
        19: { fuerza:1, constitucion:1, carisma:1 },
        20: { constitucion:2 }
    };

    if (raza == "" || clase == "") {
        document.getElementById("errorTirada").textContent = "Elige raza y clase antes de tirar";
        return;
    }

    if (fuerza !== undefined) {
        document.getElementById("errorTirada").textContent = "Las tiradas ya fueron realizadas";
        return;
    }

    // Validar que viene el id_partida
    if (!id_partida) {
        document.getElementById("errorTirada").textContent = "Error: no se encontró la partida";
        return;
    }

    $.ajax({
        url: "../php/tiradaPersonaje.php",
        method: "POST",
        data: { id_partida: id_partida },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok") {

                fuerza       = res.resultados.fuerza.resultado       + (bonosRaza[raza].fuerza       || 0);
                destreza     = res.resultados.destreza.resultado     + (bonosRaza[raza].destreza     || 0);
                constitucion = res.resultados.constitucion.resultado + (bonosRaza[raza].constitucion || 0);
                inteligencia = res.resultados.inteligencia.resultado + (bonosRaza[raza].inteligencia || 0);
                sabiduria    = res.resultados.sabiduria.resultado    + (bonosRaza[raza].sabiduria    || 0);
                carisma      = res.resultados.carisma.resultado      + (bonosRaza[raza].carisma      || 0);

                document.getElementById("fuerza").value       = fuerza;
                document.getElementById("destreza").value     = destreza;
                document.getElementById("constitucion").value = constitucion;
                document.getElementById("inteligencia").value = inteligencia;
                document.getElementById("sabiduria").value    = sabiduria;
                document.getElementById("carisma").value      = carisma;

                var stats = ['fuerza', 'destreza', 'constitucion', 'inteligencia', 'sabiduria', 'carisma'];
                stats.forEach(function(stat) {
                    var dados     = res.resultados[stat].dados;
                    var resultado = res.resultados[stat].resultado;
                    var bono      = bonosRaza[raza][stat] || 0;
                    var detalle   = "[" + dados.join(",") + "] → " + resultado;
                    if (bono > 0) detalle += " + " + bono + " raza = " + (resultado + bono);
                    document.getElementById("detalle-" + stat).textContent = detalle;
                });

                tiradas_realizadas = true;
                estadistaca(true); // true = viene de tirada, no mostrar mensaje
                document.getElementById("btn-crear").disabled = false;

            } else {
                document.getElementById("errorTirada").textContent = "Error al realizar las tiradas";
            }
        },
        error: function() {
            document.getElementById("errorTirada").textContent = "Error de conexión con el servidor";
        }
    });
}

function estadistaca(desdeTirada) {
    var raza  = document.getElementById("id_raza").value;
    var clase = document.getElementById("id_clase").value;

    document.getElementById("errorTirada").textContent = "";

    var velocidadRaza = {
        1:30, 2:35, 3:30, 4:30, 5:25, 6:25, 7:25, 8:25,
        9:25, 10:25, 11:30, 12:30, 13:30, 14:30, 15:30,
        16:30, 17:30, 18:30, 19:30, 20:30
    };

    var vidaClase = { 1:12, 2:8, 3:8, 4:8, 5:10, 6:8, 7:10, 8:10, 9:8, 10:6, 11:8, 12:6, 13:8 };

    if (raza == "" || clase == "") return;

    if (tiradas_realizadas && !desdeTirada) {
        document.getElementById("errorTirada").textContent = "Has cambiado la raza o clase, debes volver a tirar los dados";
        fuerza = undefined; destreza = undefined; constitucion = undefined;
        inteligencia = undefined; sabiduria = undefined; carisma = undefined;
        tiradas_realizadas = false;
        ['fuerza','destreza','constitucion','inteligencia','sabiduria','carisma'].forEach(function(s) {
            document.getElementById(s).value = "10";
            document.getElementById("detalle-" + s).textContent = "";
        });
        document.getElementById("btn-crear").disabled = true;
    }

    if (destreza !== undefined) {
        var modDes = Math.floor((destreza - 10) / 2);
        document.getElementById("clase_armadura").value = 10 + modDes;
    }

    if (constitucion !== undefined) {
        var modCon = Math.floor((constitucion - 10) / 2);
        document.getElementById("vida_maxima").value = vidaClase[clase] + modCon;
    }

    document.getElementById("velocidad").value = velocidadRaza[raza];
}

function cargarCatalogos(callback) {
    $.ajax({
        url: "../php/obtenerCatalogos.php",
        method: "POST",
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok") {
                res.razas.forEach(function(raza) {
                    $("#id_raza").append("<option value='" + raza.id_raza + "'>" + raza.nombre + "</option>");
                });
                res.clases.forEach(function(clase) {
                    $("#id_clase").append("<option value='" + clase.id_clase + "'>" + clase.nombre + "</option>");
                });
                res.trasfondos.forEach(function(trasfondo) {
                    $("#id_trasfondo").append("<option value='" + trasfondo.id_trasfondo + "'>" + trasfondo.nombre + "</option>");
                });
                res.alineamientos.forEach(function(alineamiento) {
                    $("#id_alineamiento").append("<option value='" + alineamiento.id_alineamiento + "'>" + alineamiento.nombre + "</option>");
                });
            }
            // Llamar al callback despues de cargar los catalogos
            if (typeof callback === "function") callback();
        },
        error: function() {
            alert("Error al cargar los datos");
            if (typeof callback === "function") callback();
        }
    });
}
