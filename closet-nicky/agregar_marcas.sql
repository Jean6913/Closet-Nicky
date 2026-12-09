USE `closet-nicky`;

-- Intentamos agregar la columna marca. Si ya existe, esto puede dar error pero está bien.
ALTER TABLE `productos` ADD COLUMN `marca` varchar(100) DEFAULT 'Nicky';

-- Actualizar algunas marcas de productos existentes
UPDATE `productos` SET `marca` = 'Nike' WHERE id IN (2, 9);
UPDATE `productos` SET `marca` = 'Adidas' WHERE id IN (10, 11);
UPDATE `productos` SET `marca` = 'Vans' WHERE id IN (12);
UPDATE `productos` SET `marca` = 'Puma' WHERE id IN (13);

-- Variables
SET @id_hombre = (SELECT id FROM categorias WHERE nombre = 'Hombre' LIMIT 1);
SET @id_mujer = (SELECT id FROM categorias WHERE nombre = 'Mujer' LIMIT 1);
SET @id_zap = (SELECT id FROM categorias WHERE nombre = 'Zapatillas' LIMIT 1);
SET @id_acc = (SELECT id FROM categorias WHERE nombre = 'Accesorios' LIMIT 1);

-- Nuevos productos por marcas
INSERT INTO `productos` (`categoria_id`, `nombre`, `descripcion`, `precio`, `stock`, `talla`, `color`, `imagen`, `marca`) VALUES
(@id_zap, 'Nike Air Max 270', 'Zapatillas de cámara de aire para máximo confort.', 130.00, 20, '41', 'Blanco/Negro', 'zapatillas.png', 'Nike'),
(@id_zap, 'Nike Blazer Mid 77', 'Estilo clásico retro de bota alta.', 110.00, 15, '39', 'Blanco', 'zapatillas.png', 'Nike'),
(@id_hombre, 'Sudadera Nike Sportswear', 'Sudadera con capucha y logo clásico.', 60.00, 30, 'L', 'Gris', 'ropa_hombre.png', 'Nike'),

(@id_zap, 'Adidas NMD_R1', 'Estilo urbano y moderno para correr o caminar.', 140.00, 18, '42', 'Negro', 'zapatillas.png', 'Adidas'),
(@id_zap, 'Adidas Stan Smith', 'Clásicas zapatillas de cuero blanco.', 95.00, 25, '38', 'Blanco/Verde', 'zapatillas.png', 'Adidas'),
(@id_mujer, 'Camiseta Adidas Originals', 'Camiseta de algodón suave con el logo del trifolio.', 35.00, 40, 'M', 'Rosa', 'ropa_mujer.png', 'Adidas'),

(@id_zap, 'Vans Sk8-Hi', 'Clásicas de skate caña alta.', 75.00, 22, '40', 'Negro', 'zapatillas.png', 'Vans'),
(@id_acc, 'Mochila Vans Old Skool', 'Mochila resistente para el día a día.', 45.00, 15, 'Única', 'Negro', 'accesorios.png', 'Vans'),

(@id_zap, 'Puma RS-X3', 'Zapatillas chunky con colores vibrantes.', 115.00, 12, '41', 'Multicolor', 'zapatillas.png', 'Puma'),
(@id_mujer, 'Puma Suede Classic', 'Zapatillas icónicas de gamuza.', 80.00, 20, '37', 'Rojo', 'zapatillas.png', 'Puma'),

(@id_zap, 'Reebok Club C 85', 'Estilo vintage, cuero impecable.', 85.00, 15, '39', 'Blanco', 'zapatillas.png', 'Reebok'),
(@id_zap, 'Reebok Classic Leather', 'Las de siempre, máxima comodidad.', 90.00, 25, '40', 'Negro', 'zapatillas.png', 'Reebok'),

(@id_zap, 'Converse Chuck Taylor All Star', 'Las zapatillas de lona más famosas del mundo.', 60.00, 50, '38', 'Blanco', 'zapatillas.png', 'Converse'),
(@id_zap, 'Converse Run Star Hike', 'Plataforma alta y suela dentada.', 110.00, 18, '37', 'Negro', 'zapatillas.png', 'Converse');
