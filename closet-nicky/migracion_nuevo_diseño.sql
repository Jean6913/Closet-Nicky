-- ============================================================
--  MIGRACIÓN: Agrega columnas nuevas a la BD existente
--  closet-nicky  (sin recrear nada que ya existe)
--  Ejecutar en: http://localhost/phpmyadmin  >  SQL
-- ============================================================

USE `closet-nicky`;

-- Agrega columnas nuevas a productos si no existen
ALTER TABLE `productos`
  ADD COLUMN IF NOT EXISTS `precio_original` DECIMAL(10,2) DEFAULT NULL    COMMENT 'Precio antes del descuento',
  ADD COLUMN IF NOT EXISTS `rating`          DECIMAL(2,1)  DEFAULT 4.5      COMMENT 'Valoración promedio',
  ADD COLUMN IF NOT EXISTS `reviews`         INT           DEFAULT 0         COMMENT 'Número de reseñas',
  ADD COLUMN IF NOT EXISTS `badge`           VARCHAR(20)   DEFAULT NULL      COMMENT 'Etiqueta: NUEVO, OFERTA, TOP',
  ADD COLUMN IF NOT EXISTS `imagen_url`      TEXT          DEFAULT NULL      COMMENT 'URL externa de imagen (Unsplash etc.)',
  ADD COLUMN IF NOT EXISTS `tallas`          VARCHAR(150)  DEFAULT '["Único"]' COMMENT 'JSON: ["38","39","40"]',
  ADD COLUMN IF NOT EXISTS `activo`          TINYINT(1)    DEFAULT 1         COMMENT '1=visible, 0=oculto';

-- Actualizar productos existentes con datos de ejemplo
UPDATE `productos` SET activo = 1 WHERE activo IS NULL;

-- ----  TABLA: codigos_descuento (nueva) ----
CREATE TABLE IF NOT EXISTS `codigos_descuento` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `codigo`        VARCHAR(30) UNIQUE NOT NULL,
  `porcentaje`    TINYINT UNSIGNED   NOT NULL COMMENT '% de descuento',
  `usos_max`      INT                DEFAULT NULL,
  `usos_actuales` INT                DEFAULT 0,
  `activo`        TINYINT(1)         DEFAULT 1,
  `expira_en`     DATETIME           DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Códigos de descuento
INSERT IGNORE INTO `codigos_descuento` (codigo, porcentaje, usos_max, activo) VALUES
  ('NICKY40',      40, 500,  1),
  ('BIENVENIDA10', 10, NULL, 1),
  ('FLASH20',      20, 100,  1);

-- ---- TABLA: wishlist (nueva) ----
CREATE TABLE IF NOT EXISTS `wishlist` (
  `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `usuario_id`  INT          NOT NULL,
  `producto_id` INT          NOT NULL,
  `created_at`  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_wish` (`usuario_id`, `producto_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ====== Actualizar productos existentes con imágenes externas ======
-- (Solo si la columna imagen_url está vacía)
UPDATE `productos` SET
  imagen_url      = 'https://images.unsplash.com/photo-1578768079052-aa76e52ff62e?w=600&h=600&fit=crop',
  badge           = 'NUEVO',
  tallas          = '["S","M","L","XL","XXL"]',
  rating          = 4.6,
  reviews         = 187
WHERE nombre = 'Hoodie Phantom Drop' AND (imagen_url IS NULL OR imagen_url = '');

UPDATE `productos` SET
  imagen_url      = 'https://images.unsplash.com/photo-1565978771542-0db9ab9ad3de?w=600&h=600&fit=crop',
  tallas          = '["S","M","L","XL"]',
  rating          = 4.5,
  reviews         = 98
WHERE nombre = 'Chaqueta Neon Rebel' AND (imagen_url IS NULL OR imagen_url = '');

-- ===== Insertar los 8 productos nuevos del diseño (con imagen_url) =====
-- Usa INSERT IGNORE para no duplicar si ya existen
INSERT IGNORE INTO `productos`
  (categoria_id, nombre, descripcion, precio, precio_original, rating, reviews, badge, stock, tallas, imagen_url, marca, activo)
SELECT c.id, p.nombre, p.descripcion, p.precio, p.precio_original, p.rating, p.reviews, p.badge, p.stock, p.tallas, p.imagen_url, p.marca, 1
FROM (SELECT
  'Air Force Neon Edition' AS nombre,
  'Edición limitada con suela neon, máxima comodidad streetwear.' AS descripcion,
  189.00 AS precio, 240.00 AS precio_original, 4.8 AS rating, 312 AS reviews,
  'OFERTA' AS badge, 50 AS stock, '["38","39","40","41","42","43"]' AS tallas,
  'https://images.unsplash.com/photo-1595341888016-a392ef81b7de?w=600&h=600&fit=crop' AS imagen_url,
  'Nike' AS marca, 'Zapatillas' AS cat_nombre
UNION ALL SELECT
  'Jordan Urban Street', 'Jordan retro con estilo urbano para la calle.',
  215.00, 260.00, 4.9, 445, 'TOP', 22, '["38","39","40","41","42","43","44"]',
  'https://images.unsplash.com/photo-1618677831708-0e7fda3148b4?w=600&h=600&fit=crop', 'Nike', 'Zapatillas'
UNION ALL SELECT
  'Nike Purple Drift', 'Zapatillas deportivas en tono violeta con tecnología Air.',
  199.00, 249.00, 4.7, 256, 'OFERTA', 40, '["37","38","39","40","41","42"]',
  'https://images.unsplash.com/photo-1604671801908-6f0c6a092c05?w=600&h=600&fit=crop', 'Nike', 'Zapatillas'
UNION ALL SELECT
  'Gafas Night Vision', 'Gafas estilo futurista con lentes espejo oscuro.',
  89.00, NULL, 4.4, 73, 'NUEVO', 60, '["Único"]',
  'https://images.unsplash.com/photo-1776721891629-7b2d5f64a613?w=600&h=600&fit=crop', 'Nicky', 'Accesorios'
UNION ALL SELECT
  'Accs Night Out', 'Set de accesorios urbanos para salidas nocturnas.',
  65.00, 90.00, 4.3, 55, 'OFERTA', 75, '["Único"]',
  'https://images.unsplash.com/photo-1623138599284-b4b305f22bf0?w=600&h=600&fit=crop', 'Nicky', 'Accesorios'
UNION ALL SELECT
  'Hoodie Dark Angel', 'Sudadera oversized con bordado angel en la espalda.',
  115.00, NULL, 4.6, 134, NULL, 28, '["XS","S","M","L","XL"]',
  'https://images.unsplash.com/photo-1508216310976-c518daae0cdc?w=600&h=600&fit=crop', 'Nicky', 'Mujer'
) AS p
JOIN `categorias` c ON c.nombre = p.cat_nombre
WHERE NOT EXISTS (
  SELECT 1 FROM `productos` WHERE nombre = p.nombre
);

SELECT 'Migración completada ✓' AS resultado;
