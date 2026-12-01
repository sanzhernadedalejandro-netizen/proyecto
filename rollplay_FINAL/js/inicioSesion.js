document.addEventListener("DOMContentLoaded", inicio);

function inicio() {
    document.getElementById("boton").addEventListener("click", verificar);

    // Mostrar mensajes si vienen en la URL
    var params = new URLSearchParams(window.location.search);
    if (params.get("msg") === "cuenta_activada") {
        document.getElementById("errorLogin").style.color = "#7dc87d";
        document.getElementById("errorLogin").textContent = "Cuenta activada correctamente. Ya puedes iniciar sesion.";
    }
    if (params.get("msg") === "ya_verificado") {
        document.getElementById("errorLogin").style.color = "#7dc87d";
        document.getElementById("errorLogin").textContent = "Tu cuenta ya estaba activada. Inicia sesion.";
    }
    if (params.get("error") === "token_caducado") {
        document.getElementById("errorLogin").textContent = "El enlace de verificacion ha caducado. Registrate de nuevo.";
    }
    if (params.get("error") === "token_invalido") {
        document.getElementById("errorLogin").textContent = "Enlace de verificacion no valido.";
    }
}

function verificar() {
    var nombre    = document.getElementById("usuario").value;
    var contrasena = document.getElementById("contrasena").value;

    document.getElementById("errorLogin").textContent = "";

    if (nombre == "" || contrasena == "") {
        document.getElementById("errorLogin").textContent = "Por favor, completa todos los campos";
        return;
    }

    $.ajax({
        url: "../php/sesion.php",
        method: "POST",
        data: { nombre: nombre, contrasena: contrasena },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);

            if (res.estado == "exito") {
                window.location.href = "registroPartidas.html";

            } else if (res.estado == "no_verificado") {
                document.getElementById("errorLogin").textContent = "Debes verificar tu email antes de iniciar sesion. Revisa tu bandeja de entrada.";

            } else {
                document.getElementById("errorLogin").textContent = "Usuario o contrasena incorrectos";
            }
        },
        error: function() {
            document.getElementById("errorLogin").textContent = "Error de conexion con el servidor";
        }
    });
}
