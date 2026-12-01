-- ============================================================
-- MAPA DE COMBATE — CUADRÍCULA 15x15
-- ============================================================

-- Tabla para las posiciones de las fichas en el mapa de combate
CREATE TABLE IF NOT EXISTS `mapa_combate` (
    `id`            INT AUTO_INCREMENT PRIMARY KEY,
    `id_partida`    INT NOT NULL,
    `tipo`          ENUM('jugador','enemigo') NOT NULL,
    `id_referencia` INT NOT NULL,       -- id_usuario si jugador, id_enemigo si enemigo
    `nombre`        VARCHAR(100) NOT NULL,
    `inicial`       VARCHAR(2) NOT NULL, -- inicial del nombre para mostrar en la ficha
    `x`             INT NOT NULL,        -- columna 0-14
    `y`             INT NOT NULL,        -- fila 0-14
    `color`         VARCHAR(7) DEFAULT '#C9A84C',
    `vida_actual`   INT DEFAULT 0,
    `vida_maxima`   INT DEFAULT 0,
    `velocidad`     INT DEFAULT 30,      -- en pies, 30 = 6 casillas
    `activo`        TINYINT(1) DEFAULT 1, -- 0 = eliminado del combate
    `imagen`        TEXT DEFAULT NULL, -- base64 imagen del personaje
    FOREIGN KEY (`id_partida`) REFERENCES `partidas`(`id_partida`)
);

-- Añadir columna combate_activo a partidas si no existe
-- (ya debería existir del sistema_tiradas.sql)
-- ALTER TABLE partidas ADD combate_activo TINYINT(1) DEFAULT 0;

-- ============================================================
-- COLORES POR CLASE
-- ============================================================
-- 1  Bárbaro     → #C84A4A (rojo)
-- 2  Bardo       → #A84AC8 (púrpura)
-- 3  Clérigo     → #E8C97A (dorado claro)
-- 4  Druida      → #4AC87A (verde)
-- 5  Guerrero    → #4A7AC8 (azul acero)
-- 6  Monje       → #C8A44A (naranja dorado)
-- 7  Paladín     → #E8E8E8 (blanco)
-- 8  Explorador  → #4AC84A (verde bosque)
-- 9  Pillo       → #4AC8C8 (cian)
-- 10 Hechicero   → #C84AC8 (magenta)
-- 11 Brujo       → #8A4AC8 (violeta)
-- 12 Mago        → #4A8AC8 (azul)
-- 13 Artificero  → #C8874A (naranja)
-- Enemigos       → #C84A4A (rojo oscuro)

-- Si la tabla ya existe añadir columna imagen:
-- ALTER TABLE mapa_combate ADD imagen TEXT DEFAULT NULL;
