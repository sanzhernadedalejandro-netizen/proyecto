# RollPlay

Plataforma multijugador de rol de mesa en el navegador, inspirada en D&D 5e. Proyecto final del Grado Superior en Desarrollo de Aplicaciones Web (IES María Moliner).

![Captura de RollPlay](capturas/partida.png)

## Funcionalidades

- Registro de usuarios con verificación por email y contraseñas cifradas
- Creación de personajes y gestión de partidas (crear, unirse, abandonar, expulsar jugadores)
- Combate por turnos con iniciativa en una cuadrícula de 15×15 (distancia de Chebyshev)
- Tiradas de dados con modificadores por característica
- Sistema de hechizos, objetos, enemigos, experiencia y niveles
- Mapas y avatares personalizables (subida de imágenes)
- Chat dentro de la partida

## Tecnologías

PHP (PDO), MySQL, JavaScript y jQuery, HTML5 Canvas, CSS3, PHPMailer

## Estructura

- `html/`: páginas de la aplicación
- `css/`, `js/`: estilos y lógica del cliente
- `php/`: endpoints del servidor y acceso a la base de datos

## Instalación en local

1. Instala [XAMPP](https://www.apachefriends.org/) (Apache + MySQL).
2. Copia el proyecto en `htdocs`.
3. Crea una base de datos en phpMyAdmin e importa `database.sql`.
4. Configura la conexión a la base de datos y el correo (PHPMailer) con tus propios datos.
5. Abre `http://localhost/<carpeta>/index.html`.

## Autor

Alejandro Sanz Hernández · [GitHub](https://github.com/sanzhernadedalejandro-netizen)
