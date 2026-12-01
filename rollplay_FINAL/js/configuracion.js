document.addEventListener("DOMContentLoaded", inicio);

function inicio() {
    cargarPerfil();
    document.getElementById("btn-guardar-avatar").addEventListener("click", guardarAvatar);
    document.getElementById("btn-guardar-nombre").addEventListener("click", guardarNombre);
    document.getElementById("btn-guardar-contrasena").addEventListener("click", guardarContrasena);

    // Preview de imagen al seleccionar
    document.getElementById("input-avatar").addEventListener("change", previewAvatar);
}

// ════════════════════════════════════════
// CARGAR PERFIL
// ════════════════════════════════════════

function cargarPerfil() {
    $.ajax({
        url: "../php/obtenerPerfil.php",
        method: "POST",
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok") {
                // Nombre
                document.getElementById("avatar-nombre").textContent = res.nombre;
                document.getElementById("nuevo-nombre").value = res.nombre;

                // Inicial del avatar
                document.getElementById("avatar-inicial").textContent = res.nombre.charAt(0).toUpperCase();

                // Imagen si existe
                if (res.imagen) {
                    document.getElementById("avatar-img").src = res.imagen;
                    document.getElementById("avatar-img").style.display = "block";
                    document.getElementById("avatar-inicial").style.display = "none";
                }

                // Estadisticas
                document.getElementById("stat-partidas").textContent   = res.stats.partidas;
                document.getElementById("stat-master").textContent     = res.stats.master;
                document.getElementById("stat-personajes").textContent = res.stats.personajes;
                document.getElementById("stat-tiradas").textContent    = res.stats.tiradas;
            }
        },
        error: function() {
            console.log("Error al cargar el perfil");
        }
    });
}

// ════════════════════════════════════════
// AVATAR
// ════════════════════════════════════════

function previewAvatar() {
    var archivo = document.getElementById("input-avatar").files[0];
    if (!archivo) return;

    var reader = new FileReader();
    reader.onload = function(e) {
        document.getElementById("avatar-img").src = e.target.result;
        document.getElementById("avatar-img").style.display = "block";
        document.getElementById("avatar-inicial").style.display = "none";
    };
    reader.readAsDataURL(archivo);
}

function guardarAvatar() {
    var archivo = document.getElementById("input-avatar").files[0];
    document.getElementById("error-avatar").textContent = "";
    document.getElementById("ok-avatar").textContent    = "";

    if (!archivo) {
        document.getElementById("error-avatar").textContent = "Selecciona una imagen primero";
        return;
    }

    var formData = new FormData();
    formData.append("avatar", archivo);

    $.ajax({
        url: "../php/subirAvatar.php",
        method: "POST",
        data: formData,
        processData: false,
        contentType: false,
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok") {
                document.getElementById("ok-avatar").textContent = "Foto actualizada correctamente";
                document.getElementById("avatar-img").src = res.imagen;
                document.getElementById("avatar-img").style.display = "block";
                document.getElementById("avatar-inicial").style.display = "none";
            } else {
                document.getElementById("error-avatar").textContent = res.mensaje;
            }
        },
        error: function() {
            document.getElementById("error-avatar").textContent = "Error de conexion con el servidor";
        }
    });
}

// ════════════════════════════════════════
// NOMBRE
// ════════════════════════════════════════

function guardarNombre() {
    var nombre = document.getElementById("nuevo-nombre").value;
    document.getElementById("errorNombre").textContent = "";
    document.getElementById("error-nombre").textContent = "";
    document.getElementById("ok-nombre").textContent    = "";

    if (nombre == "") {
        document.getElementById("errorNombre").textContent = "El nombre es obligatorio";
        return;
    }

    $.ajax({
        url: "../php/cambiarNombre.php",
        method: "POST",
        data: { nombre: nombre },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok") {
                document.getElementById("ok-nombre").textContent = "Nombre actualizado correctamente";
                document.getElementById("avatar-nombre").textContent = res.nombre;
                document.getElementById("avatar-inicial").textContent = res.nombre.charAt(0).toUpperCase();
            } else {
                document.getElementById("error-nombre").textContent = res.mensaje;
            }
        },
        error: function() {
            document.getElementById("error-nombre").textContent = "Error de conexion con el servidor";
        }
    });
}

// ════════════════════════════════════════
// CONTRASEÑA
// ════════════════════════════════════════

function guardarContrasena() {
    var actual    = document.getElementById("contrasena-actual").value;
    var nueva     = document.getElementById("contrasena-nueva").value;
    var verificar = document.getElementById("contrasena-verificar").value;

    document.getElementById("errorActual").textContent   = "";
    document.getElementById("errorNueva").textContent    = "";
    document.getElementById("errorVerificar").textContent = "";
    document.getElementById("error-contrasena").textContent = "";
    document.getElementById("ok-contrasena").textContent    = "";

    var hayError = false;

    if (actual == "") {
        document.getElementById("errorActual").textContent = "Introduce tu contraseña actual";
        hayError = true;
    }
    if (nueva == "") {
        document.getElementById("errorNueva").textContent = "Introduce la nueva contraseña";
        hayError = true;
    }
    if (nueva != verificar) {
        document.getElementById("errorVerificar").textContent = "Las contraseñas no coinciden";
        hayError = true;
    }
    if (hayError) return;

    $.ajax({
        url: "../php/cambiarContrasena.php",
        method: "POST",
        data: { contrasena_actual: actual, contrasena_nueva: nueva },
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok") {
                document.getElementById("ok-contrasena").textContent = "Contraseña cambiada correctamente";
                document.getElementById("contrasena-actual").value   = "";
                document.getElementById("contrasena-nueva").value    = "";
                document.getElementById("contrasena-verificar").value = "";
            } else {
                document.getElementById("error-contrasena").textContent = res.mensaje;
            }
        },
        error: function() {
            document.getElementById("error-contrasena").textContent = "Error de conexion con el servidor";
        }
    });
}
