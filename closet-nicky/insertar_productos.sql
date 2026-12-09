USE `closet-nicky`;

-- Agregar categoría Accesorios si no existe
INSERT IGNORE INTO `categorias` (`nombre`) VALUES ('Accesorios');

-- Variables para asegurar la relación con las categorías correctas
SET @id_hombre = (SELECT id FROM categorias WHERE nombre = 'Hombre' LIMIT 1);
SET @id_mujer = (SELECT id FROM categorias WHERE nombre = 'Mujer' LIMIT 1);
SET @id_zap = (SELECT id FROM categorias WHERE nombre = 'Zapatillas' LIMIT 1);
SET @id_acc = (SELECT id FROM categorias WHERE nombre = 'Accesorios' LIMIT 1);

-- Inserción masiva de productos (las imágenes tienen nombres genéricos que tú podrás cambiar luego)
INSERT INTO `productos` (`categoria_id`, `nombre`, `descripcion`, `precio`, `stock`, `talla`, `color`, `imagen`) VALUES
(@id_hombre, 'Camisa Oxford Slim Fit', 'Camisa elegante para hombre, ideal para eventos formales o la oficina.', 35.00, 40, 'L', 'Celeste', 'img/camisa_oxford.jpg'),
(@id_hombre, 'Pantalón Chino Clásico', 'Pantalón versátil en corte recto para un look casual y cómodo.', 45.99, 25, '32', 'Khaki', 'img/pantalon_chino.jpg'),
(@id_hombre, 'Chaqueta de Cuero Sintético', 'Chaqueta estilo biker para hombre, perfecta para salidas nocturnas.', 75.00, 10, 'M', 'Negro', 'img/chaqueta_cuero.jpg'),
(@id_hombre, 'Suéter de Hilo Ligero', 'Suéter ligero para climas de entretiempo.', 28.00, 30, 'M', 'Gris', 'img/sueter_hilo.jpg'),

(@id_mujer, 'Vestido Floral de Verano', 'Vestido ligero con estampado de flores, ideal para días soleados.', 29.99, 30, 'S', 'Multicolor', 'img/vestido_floral.jpg'),
(@id_mujer, 'Top Halter de Seda', 'Top elegante con cuello halter, suave al tacto.', 22.50, 18, 'M', 'Rosa', 'img/top_seda.jpg'),
(@id_mujer, 'Jeans Mom Fit Tiro Alto', 'Pantalón de mezclilla cómodo con ajuste clásico de los 90s.', 40.00, 35, '28', 'Azul Claro', 'img/jeans_mom.jpg'),
(@id_mujer, 'Conjunto Coquette Elegante', 'Conjunto de dos piezas con lazos característicos de la marca.', 55.00, 12, 'M', 'Beige', 'img/conjunto_coquette.jpg'),

(@id_zap, 'Zapatillas Running Pro', 'Zapatillas deportivas ligeras con suela absorbente de impactos.', 65.00, 50, '42', 'Gris', 'img/running_pro.jpg'),
(@id_zap, 'Zapatillas Urbanas Altas', 'Zapatillas de corte alto con estilo urbano y suela gruesa.', 55.00, 20, '40', 'Negro', 'img/zapatillas_altas.jpg'),
(@id_zap, 'Zapatillas Casuales de Lona', 'Zapatillas básicas para el día a día, combinan con todo.', 30.00, 60, '39', 'Rojo', 'img/zapatillas_lona.jpg'),
(@id_zap, 'Zapatillas Chunky Nicky', 'Zapatillas Chunky exclusivas con detalles en rosa nicky.', 70.00, 15, '38', 'Rosa', 'img/chunky_nicky.jpg'),

(@id_acc, 'Reloj Minimalista Negro', 'Reloj de pulsera con diseño minimalista y correa de cuero genuino.', 45.00, 15, 'Única', 'Negro', 'img/reloj_negro.jpg'),
(@id_acc, 'Gafas de Sol Cat Eye', 'Gafas de sol con protección UV400, estilo retro.', 18.00, 45, 'Única', 'Carey', 'img/gafas_cateye.jpg'),
(@id_acc, 'Collar con Dije de Corazón', 'Collar delicado bañado en oro, ideal para regalar.', 25.00, 20, 'Única', 'Oro', 'img/collar_corazon.jpg'),
(@id_acc, 'Bolso Cruzado de Cuero', 'Bolso mediano cruzado, ideal para llevar lo esencial con estilo.', 35.00, 10, 'Única', 'Café', 'img/bolso_cruzado.jpg');
