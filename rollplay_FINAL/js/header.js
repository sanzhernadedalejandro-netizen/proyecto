document.addEventListener("DOMContentLoaded", cargarHeader);

function cargarHeader() {
    $.ajax({
        url: "../php/obtenerAvatar.php",
        method: "POST",
        success: function(respuesta) {
            var res = JSON.parse(respuesta);
            if (res.estado == "ok") {
                // Mostrar nombre
                document.getElementById("header-nombre").textContent = res.nombre;

                // Mostrar imagen o inicial
                if (res.imagen) {
                    document.getElementById("header-avatar-img").src = res.imagen;
                    document.getElementById("header-avatar-img").style.display = "block";
                    document.getElementById("header-avatar-inicial").style.display = "none";
                } else {
                    document.getElementById("header-avatar-inicial").textContent = res.nombre.charAt(0).toUpperCase();
                }

                // Mostrar nombre en el menu
                document.getElementById("menu-nombre").textContent = res.nombre;
                if (res.imagen) {
                    document.getElementById("menu-avatar-img").src = res.imagen;
                    document.getElementById("menu-avatar-img").style.display = "block";
                    document.getElementById("menu-avatar-inicial").style.display = "none";
                } else {
                    document.getElementById("menu-avatar-inicial").textContent = res.nombre.charAt(0).toUpperCase();
                }
            }
        },
        error: function() {
            console.log("Error al cargar el header");
        }
    });

    // Toggle menu al hacer click en el boton
    document.getElementById("header-user-btn").addEventListener("click", function(e) {
        e.stopPropagation();
        var menu = document.getElementById("user-menu");
        menu.classList.toggle("visible");
    });

    // Cerrar menu al hacer click fuera
    document.addEventListener("click", function() {
        document.getElementById("user-menu").classList.remove("visible");
    });
}
