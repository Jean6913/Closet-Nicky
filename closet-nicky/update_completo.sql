USE `closet-nicky`;

-- 1. Estructura de la tabla `marcas`
CREATE TABLE IF NOT EXISTS `marcas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `banner` varchar(255) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insertar Marcas Destacadas y Adicionales
INSERT INTO `marcas` (`nombre`, `logo`, `banner`) VALUES 
('Nike', 'img/marcas/nike_logo.png', 'img/marcas/nike_banner.jpg'),
('Adidas', 'img/marcas/adidas_logo.png', 'img/marcas/adidas_banner.jpg'),
('Puma', 'img/marcas/puma_logo.png', 'img/marcas/puma_banner.jpg'),
('Vans', 'img/marcas/vans_logo.png', 'img/marcas/vans_banner.jpg'),
('New Balance', 'img/marcas/nb_logo.png', 'img/marcas/nb_banner.jpg'),
('Converse', 'img/marcas/converse_logo.png', 'img/marcas/converse_banner.jpg'),
('Jordan', 'img/marcas/jordan_logo.png', 'img/marcas/jordan_banner.jpg'),
('Reebok', 'img/marcas/reebok_logo.png', 'img/marcas/reebok_banner.jpg'),
('Under Armour', 'img/marcas/ua_logo.png', 'img/marcas/ua_banner.jpg'),
('Tommy Hilfiger', 'img/marcas/tommy_logo.png', 'img/marcas/tommy_banner.jpg'),
('Calvin Klein', 'img/marcas/ck_logo.png', 'img/marcas/ck_banner.jpg'),
('Levi''s', 'img/marcas/levis_logo.png', 'img/marcas/levis_banner.jpg');

-- 2. Modificar tabla `productos` para añadir nuevos campos de review y ofertas
ALTER TABLE `productos` 
ADD COLUMN IF NOT EXISTS `calificacion` decimal(3,2) DEFAULT 5.00,
ADD COLUMN IF NOT EXISTS `numero_resenas` int(11) DEFAULT 0,
ADD COLUMN IF NOT EXISTS `es_oferta` tinyint(1) DEFAULT 0,
ADD COLUMN IF NOT EXISTS `precio_oferta` decimal(10,2) DEFAULT NULL,
ADD COLUMN IF NOT EXISTS `colores_disponibles` varchar(255) DEFAULT NULL,
ADD COLUMN IF NOT EXISTS `tallas_disponibles` varchar(255) DEFAULT NULL;

-- 3. Crear tabla `cupones`
CREATE TABLE IF NOT EXISTS `cupones` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `codigo` varchar(50) NOT NULL,
  `tipo` enum('porcentaje', 'monto_fijo', 'envio_gratis') NOT NULL DEFAULT 'porcentaje',
  `valor` decimal(10,2) NOT NULL,
  `marca_id` int(11) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo_unico` (`codigo`),
  KEY `fk_cupon_marca` (`marca_id`),
  CONSTRAINT `fk_cupon_marca` FOREIGN KEY (`marca_id`) REFERENCES `marcas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insertar Cupones
-- Cupones Generales
INSERT INTO `cupones` (`codigo`, `tipo`, `valor`) VALUES 
('NICKY10', 'porcentaje', 10.00),
('NICKY15', 'porcentaje', 15.00),
('NICKY20', 'porcentaje', 20.00),
('BIENVENIDO25', 'porcentaje', 25.00),
('STREET30', 'porcentaje', 30.00);

-- Cupones Especiales
INSERT INTO `cupones` (`codigo`, `tipo`, `valor`) VALUES 
('ENVIOGRATIS', 'envio_gratis', 0.00),
('BLACKFRIDAY', 'porcentaje', 40.00),
('CYBERMONDAY', 'porcentaje', 35.00),
('NAVIDAD25', 'porcentaje', 25.00),
('CLIENTEVIP', 'porcentaje', 30.00);

-- Cupones por Marca (Necesitamos los IDs, los buscamos por nombre)
INSERT INTO `cupones` (`codigo`, `tipo`, `valor`, `marca_id`) VALUES 
('NIKE15', 'porcentaje', 15.00, (SELECT id FROM marcas WHERE nombre='Nike')),
('ADIDAS20', 'porcentaje', 20.00, (SELECT id FROM marcas WHERE nombre='Adidas')),
('PUMA15', 'porcentaje', 15.00, (SELECT id FROM marcas WHERE nombre='Puma')),
('VANS10', 'porcentaje', 10.00, (SELECT id FROM marcas WHERE nombre='Vans')),
('NB20', 'porcentaje', 20.00, (SELECT id FROM marcas WHERE nombre='New Balance'));

-- 4. Modificar tabla `pedidos` para desglose
ALTER TABLE `pedidos`
ADD COLUMN IF NOT EXISTS `numero_pedido` varchar(50) DEFAULT NULL,
ADD COLUMN IF NOT EXISTS `subtotal` decimal(10,2) NOT NULL DEFAULT 0.00,
ADD COLUMN IF NOT EXISTS `impuestos` decimal(10,2) NOT NULL DEFAULT 0.00,
ADD COLUMN IF NOT EXISTS `descuento_cupon` decimal(10,2) NOT NULL DEFAULT 0.00,
ADD COLUMN IF NOT EXISTS `codigo_cupon` varchar(50) DEFAULT NULL,
ADD COLUMN IF NOT EXISTS `estado` varchar(50) DEFAULT 'Recibido';

-- 5. Insertar Nuevos Productos Requeridos (Muestra representativa para llegar a los números requeridos)
SET @id_hombre = (SELECT id FROM categorias WHERE nombre = 'Hombre' LIMIT 1);
SET @id_mujer = (SELECT id FROM categorias WHERE nombre = 'Mujer' LIMIT 1);
SET @id_zap = (SELECT id FROM categorias WHERE nombre = 'Zapatillas' LIMIT 1);
SET @id_acc = (SELECT id FROM categorias WHERE nombre = 'Accesorios' LIMIT 1);
-- Crear categoría de Ofertas si no existe o simplemente usaremos el flag es_oferta.

-- Hombres (+15 productos)
INSERT INTO `productos` (`categoria_id`, `nombre`, `descripcion`, `precio`, `stock`, `marca`, `colores_disponibles`, `tallas_disponibles`, `calificacion`, `numero_resenas`) VALUES
(@id_hombre, 'Hoodie Oversize Negro', 'Hoodie urbano premium', 45.00, 30, 'Nicky', 'Negro,Gris', 'S,M,L,XL', 4.8, 120),
(@id_hombre, 'Hoodie Essential Gris', 'Hoodie clásico', 40.00, 25, 'Nicky', 'Gris', 'M,L,XL', 4.5, 80),
(@id_hombre, 'Camiseta Basic Blanca', 'Camiseta de algodón 100%', 20.00, 50, 'Nicky', 'Blanco,Negro', 'S,M,L,XL', 4.9, 200),
(@id_hombre, 'Camiseta Graphic Street', 'Camiseta con estampado urbano', 25.00, 40, 'Nicky', 'Negro', 'M,L', 4.7, 50),
(@id_hombre, 'Chaqueta Bomber', 'Chaqueta ligera para invierno', 65.00, 15, 'Nicky', 'Verde,Negro', 'M,L,XL', 4.8, 45),
(@id_hombre, 'Chaqueta Denim Corta', 'Chaqueta de mezclilla', 55.00, 20, 'Levi''s', 'Azul', 'M,L', 4.9, 310),
(@id_hombre, 'Jogger Deportivo Slim', 'Joggers ajustados', 35.00, 45, 'Nike', 'Negro,Gris', 'S,M,L', 4.6, 90),
(@id_hombre, 'Jogger Cargo', 'Jogger con bolsillos laterales', 40.00, 30, 'Nicky', 'Khaki,Negro', 'M,L,XL', 4.5, 65),
(@id_hombre, 'Pantalón Cargo Tactical', 'Pantalón estilo militar', 50.00, 25, 'Nicky', 'Verde Oliva', '30,32,34', 4.7, 70),
(@id_hombre, 'Pantalón Cargo Ancho', 'Estilo Y2K cargo', 55.00, 20, 'Nicky', 'Negro', '32,34', 4.8, 40),
(@id_hombre, 'Conjunto Deportivo Summer', 'Short y camiseta matching', 45.00, 15, 'Adidas', 'Azul,Blanco', 'M,L', 4.4, 25),
(@id_hombre, 'Conjunto Tracksuit', 'Chaqueta y pantalón', 80.00, 10, 'Puma', 'Negro/Rojo', 'L,XL', 4.9, 110),
(@id_hombre, 'Camisa Urbana Franela', 'Camisa a cuadros', 30.00, 35, 'Nicky', 'Rojo/Negro', 'M,L,XL', 4.7, 85),
(@id_hombre, 'Camisa Manga Corta Print', 'Estampado tropical', 28.00, 25, 'Nicky', 'Multicolor', 'M,L', 4.3, 15),
(@id_hombre, 'Camiseta Polo Clásica', 'Polo piqué', 35.00, 40, 'Tommy Hilfiger', 'Blanco,Azul,Rojo', 'S,M,L,XL', 4.8, 150);

-- Mujeres (+15 productos)
INSERT INTO `productos` (`categoria_id`, `nombre`, `descripcion`, `precio`, `stock`, `marca`, `colores_disponibles`, `tallas_disponibles`, `calificacion`, `numero_resenas`) VALUES
(@id_mujer, 'Vestido Noche Elegante', 'Vestido negro ajustado', 60.00, 20, 'Zara', 'Negro', 'S,M,L', 4.9, 180),
(@id_mujer, 'Vestido Casual Verano', 'Vestido con vuelo', 35.00, 30, 'Shein', 'Floral', 'XS,S,M', 4.5, 95),
(@id_mujer, 'Blusa Seda Básica', 'Blusa suave', 28.00, 40, 'Nicky', 'Blanco,Beige', 'S,M,L', 4.7, 110),
(@id_mujer, 'Blusa Transparente Fiesta', 'Para salidas de noche', 32.00, 25, 'Nicky', 'Negro', 'S,M', 4.6, 75),
(@id_mujer, 'Crop Top Ribbed', 'Top ajustado', 18.00, 50, 'Nicky', 'Rosa,Blanco,Negro', 'XS,S,M,L', 4.8, 220),
(@id_mujer, 'Crop Top Asimétrico', 'Diseño moderno', 22.00, 35, 'Nicky', 'Rojo', 'S,M', 4.5, 60),
(@id_mujer, 'Jeans Wide Leg', 'Pantalón ancho tiro alto', 45.00, 40, 'Levi''s', 'Azul Claro', '26,28,30,32', 4.9, 350),
(@id_mujer, 'Jeans Skinny Push Up', 'Ajuste perfecto', 40.00, 30, 'Nicky', 'Negro', '26,28,30', 4.7, 140),
(@id_mujer, 'Hoodie Cropped', 'Hoodie corto', 35.00, 25, 'Nike', 'Rosa,Gris', 'S,M', 4.8, 90),
(@id_mujer, 'Hoodie Oversize Cozy', 'Súper cómodo', 45.00, 20, 'Adidas', 'Beige', 'M,L', 4.9, 115),
(@id_mujer, 'Chaqueta Puffer Corta', 'Chaqueta de invierno', 65.00, 15, 'Calvin Klein', 'Negro,Plata', 'S,M,L', 4.7, 80),
(@id_mujer, 'Chaqueta Biker Cuero', 'Estilo rockero', 75.00, 10, 'Zara', 'Negro', 'S,M', 4.8, 200),
(@id_mujer, 'Conjunto Seamless Gym', 'Leggings y top', 45.00, 30, 'Under Armour', 'Azul,Negro', 'S,M,L', 4.9, 175),
(@id_mujer, 'Conjunto Casual Lounge', 'Sudadera y jogger', 55.00, 25, 'Nicky', 'Gris Jaspeado', 'M,L', 4.6, 65),
(@id_mujer, 'Falda Plisada', 'Estilo tennis', 25.00, 35, 'Nicky', 'Blanco,Negro', 'S,M,L', 4.5, 85);

-- Ofertas (+15 productos)
INSERT INTO `productos` (`categoria_id`, `nombre`, `descripcion`, `precio`, `precio_oferta`, `es_oferta`, `stock`, `marca`, `calificacion`) VALUES
(@id_zap, 'Nike Air Max 90', 'Clásico retro', 140.00, 99.99, 1, 15, 'Nike', 4.8),
(@id_zap, 'Adidas Campus 00s', 'Estilo skate', 110.00, 85.00, 1, 20, 'Adidas', 4.9),
(@id_zap, 'New Balance 550', 'Zapatilla baloncesto retro', 130.00, 95.00, 1, 10, 'New Balance', 4.7),
(@id_hombre, 'Camiseta Nike Sportswear', 'Camiseta logo', 35.00, 20.00, 1, 40, 'Nike', 4.5),
(@id_mujer, 'Leggings Puma Essentials', 'Leggings cómodos', 45.00, 25.00, 1, 30, 'Puma', 4.6),
(@id_zap, 'Vans Sk8-Hi', 'Zapatilla alta', 85.00, 55.00, 1, 25, 'Vans', 4.8),
(@id_acc, 'Mochila Jordan', 'Mochila espaciosa', 60.00, 40.00, 1, 15, 'Jordan', 4.9),
(@id_zap, 'Reebok Club C 85', 'Zapatilla tenis vintage', 90.00, 60.00, 1, 22, 'Reebok', 4.7),
(@id_hombre, 'Sudadera Under Armour', 'Sudadera técnica', 65.00, 45.00, 1, 18, 'Under Armour', 4.6),
(@id_mujer, 'Vestido Calvin Klein', 'Vestido casual', 80.00, 50.00, 1, 12, 'Calvin Klein', 4.8),
(@id_zap, 'Converse Chuck Taylor All Star', 'Clásico lona', 65.00, 45.00, 1, 35, 'Converse', 4.9),
(@id_acc, 'Gorra Tommy Hilfiger', 'Gorra logo', 35.00, 20.00, 1, 28, 'Tommy Hilfiger', 4.5),
(@id_hombre, 'Pantalón Levi''s 501', 'Jeans originales', 90.00, 65.00, 1, 20, 'Levi''s', 4.8),
(@id_zap, 'Nike Air Max 270', 'Cámara de aire grande', 160.00, 115.00, 1, 14, 'Nike', 4.7),
(@id_mujer, 'Conjunto Adidas Originals', 'Chándal clásico', 95.00, 65.00, 1, 10, 'Adidas', 4.9);
