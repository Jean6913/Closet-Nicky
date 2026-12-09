USE `closet-nicky`;

SET @id_hombre = (SELECT id FROM categorias WHERE nombre = 'Hombre' LIMIT 1);
SET @id_mujer = (SELECT id FROM categorias WHERE nombre = 'Mujer' LIMIT 1);
SET @id_zap = (SELECT id FROM categorias WHERE nombre = 'Zapatillas' LIMIT 1);
SET @id_acc = (SELECT id FROM categorias WHERE nombre = 'Accesorios' LIMIT 1);

INSERT INTO `productos` (`categoria_id`, `nombre`, `descripcion`, `precio`, `stock`, `talla`, `color`, `imagen`, `marca`) VALUES
-- Nike
(@id_zap, 'Nike Air Force 1 ''07', 'Clásico diseño de baloncesto.', 120.00, 20, '40', 'Blanco', 'zapatillas.png', 'Nike'),
(@id_zap, 'Nike React Infinity Run', 'Zapatillas para correr con amortiguación.', 160.00, 15, '42', 'Negro/Rojo', 'zapatillas.png', 'Nike'),
(@id_zap, 'Nike Dunk Low', 'Estilo urbano y de skate.', 110.00, 30, '39', 'Blanco/Negro', 'zapatillas.png', 'Nike'),
(@id_zap, 'Nike SB Dunk High', 'Zapatillas altas de skate.', 125.00, 10, '41', 'Gris', 'zapatillas.png', 'Nike'),
(@id_zap, 'Nike ZoomX Vaporfly', 'Zapatillas de competición ultra ligeras.', 250.00, 8, '43', 'Verde', 'zapatillas.png', 'Nike'),
(@id_hombre, 'Pantalón Deportivo Nike Dri-FIT', 'Pantalón cómodo para entrenar.', 55.00, 25, 'M', 'Negro', 'ropa_hombre.png', 'Nike'),
(@id_mujer, 'Chaqueta Cortavientos Nike', 'Chaqueta ligera para correr.', 80.00, 15, 'S', 'Rosa', 'ropa_mujer.png', 'Nike'),
(@id_acc, 'Gorra Nike Sportswear', 'Gorra clásica ajustable.', 25.00, 40, 'Única', 'Blanco', 'accesorios.png', 'Nike'),
(@id_acc, 'Mochila Nike Brasilia', 'Mochila espaciosa para el gimnasio.', 45.00, 20, 'Única', 'Azul', 'accesorios.png', 'Nike'),
(@id_acc, 'Calcetines Nike Everyday', 'Pack de calcetines deportivos.', 15.00, 50, 'M', 'Blanco', 'accesorios.png', 'Nike'),

-- Adidas
(@id_zap, 'Adidas Ultraboost 22', 'Retorno de energía increíble y comodidad.', 180.00, 18, '41', 'Negro', 'zapatillas.png', 'Adidas'),
(@id_zap, 'Adidas Superstar', 'La clásica zapatilla de la puntera de goma.', 100.00, 25, '38', 'Blanco/Negro', 'zapatillas.png', 'Adidas'),
(@id_zap, 'Adidas Gazelle', 'Zapatilla de ante suave estilo retro.', 90.00, 20, '40', 'Azul Marino', 'zapatillas.png', 'Adidas'),
(@id_zap, 'Adidas Forum Low', 'Estilo de baloncesto clásico.', 110.00, 15, '42', 'Blanco/Azul', 'zapatillas.png', 'Adidas'),
(@id_zap, 'Adidas Yeezy Boost 350', 'Diseño exclusivo y máxima comodidad.', 300.00, 5, '43', 'Gris', 'zapatillas.png', 'Adidas'),
(@id_hombre, 'Pantalón Adidas Tiro 21', 'Pantalón de entrenamiento ajustado.', 50.00, 30, 'L', 'Negro', 'ropa_hombre.png', 'Adidas'),
(@id_mujer, 'Chaqueta Adidas Originals Firebird', 'Chaqueta retro con estilo.', 75.00, 12, 'M', 'Rojo', 'ropa_mujer.png', 'Adidas'),
(@id_acc, 'Gorra Adidas Trefoil', 'Gorra de algodón con logo bordado.', 22.00, 35, 'Única', 'Negro', 'accesorios.png', 'Adidas'),
(@id_acc, 'Riñonera Adidas Essential', 'Práctica riñonera para el día a día.', 28.00, 20, 'Única', 'Negro', 'accesorios.png', 'Adidas'),
(@id_acc, 'Calcetines Adidas Crew', 'Pack de 3 calcetines clásicos.', 18.00, 40, 'L', 'Blanco', 'accesorios.png', 'Adidas'),

-- Vans
(@id_zap, 'Vans Slip-On', 'Zapatillas sin cordones clásicas.', 65.00, 30, '39', 'Ajedrez', 'zapatillas.png', 'Vans'),
(@id_zap, 'Vans Authentic', 'El diseño original de Vans.', 65.00, 25, '40', 'Rojo', 'zapatillas.png', 'Vans'),
(@id_zap, 'Vans Era', 'Zapatillas de skate con cuello acolchado.', 70.00, 20, '41', 'Negro/Blanco', 'zapatillas.png', 'Vans'),
(@id_zap, 'Vans Half Cab', 'Las legendarias zapatillas de skate de caña media.', 85.00, 15, '42', 'Negro', 'zapatillas.png', 'Vans'),
(@id_zap, 'Vans UltraRange', 'Zapatillas ligeras para aventuras.', 100.00, 10, '38', 'Blanco', 'zapatillas.png', 'Vans'),
(@id_hombre, 'Sudadera Vans Classic', 'Sudadera de cuello redondo.', 55.00, 20, 'M', 'Gris', 'ropa_hombre.png', 'Vans'),
(@id_mujer, 'Camiseta Vans Off The Wall', 'Camiseta de manga corta con logo.', 30.00, 35, 'S', 'Blanco', 'ropa_mujer.png', 'Vans'),
(@id_acc, 'Gorra Vans Drop V', 'Gorra snapback de perfil alto.', 26.00, 25, 'Única', 'Negro', 'accesorios.png', 'Vans'),
(@id_acc, 'Gafas de Sol Vans Spicoli', 'Gafas de sol estilo retro.', 15.00, 40, 'Única', 'Negro', 'accesorios.png', 'Vans'),
(@id_acc, 'Calcetines Vans Classic Crew', 'Calcetines a media pierna.', 12.00, 50, 'M', 'Blanco', 'accesorios.png', 'Vans'),

-- Puma
(@id_zap, 'Puma Suede', 'Un clásico atemporal de la cultura callejera.', 75.00, 22, '40', 'Negro', 'zapatillas.png', 'Puma'),
(@id_zap, 'Puma Cali', 'Estilo desenfadado de la Costa Oeste.', 90.00, 18, '38', 'Blanco/Rosa', 'zapatillas.png', 'Puma'),
(@id_zap, 'Puma Future Rider', 'Zapatillas retro running.', 85.00, 15, '41', 'Multicolor', 'zapatillas.png', 'Puma'),
(@id_zap, 'Puma RS-X', 'Zapatillas chunky con tecnología de amortiguación.', 110.00, 12, '42', 'Blanco/Azul', 'zapatillas.png', 'Puma'),
(@id_zap, 'Puma Mayze', 'Zapatillas de plataforma para destacar.', 105.00, 20, '37', 'Blanco/Negro', 'zapatillas.png', 'Puma'),
(@id_hombre, 'Sudadera Puma Essentials', 'Sudadera cómoda para el día a día.', 45.00, 25, 'L', 'Azul Marino', 'ropa_hombre.png', 'Puma'),
(@id_mujer, 'Pantalón Puma T7', 'Pantalón deportivo con rayas laterales.', 50.00, 20, 'M', 'Negro', 'ropa_mujer.png', 'Puma'),
(@id_acc, 'Gorra Puma Metal Cat', 'Gorra con logo metálico.', 20.00, 30, 'Única', 'Gris', 'accesorios.png', 'Puma'),
(@id_acc, 'Mochila Puma Phase', 'Mochila clásica y versátil.', 35.00, 22, 'Única', 'Rosa', 'accesorios.png', 'Puma'),
(@id_acc, 'Calcetines Puma Quarter', 'Calcetines deportivos cortos.', 14.00, 45, 'M', 'Blanco', 'accesorios.png', 'Puma'),

-- Reebok
(@id_zap, 'Reebok Nano X2', 'Zapatillas versátiles para entrenamiento cruzado.', 130.00, 15, '42', 'Negro/Naranja', 'zapatillas.png', 'Reebok'),
(@id_zap, 'Reebok Zig Kinetica', 'Innovador sistema de amortiguación en zigzag.', 120.00, 12, '41', 'Blanco/Azul', 'zapatillas.png', 'Reebok'),
(@id_zap, 'Reebok Classic Nylon', 'Un clásico del running estilo retro.', 70.00, 25, '39', 'Gris', 'zapatillas.png', 'Reebok'),
(@id_zap, 'Reebok Workout Plus', 'Silueta icónica de los 80.', 85.00, 18, '40', 'Blanco', 'zapatillas.png', 'Reebok'),
(@id_zap, 'Reebok Instapump Fury', 'Diseño atrevido y tecnología Pump.', 160.00, 8, '43', 'Amarillo/Rojo', 'zapatillas.png', 'Reebok'),
(@id_hombre, 'Sudadera Reebok Identity', 'Sudadera básica con el logo Vector.', 40.00, 30, 'M', 'Negro', 'ropa_hombre.png', 'Reebok'),
(@id_mujer, 'Leggings Reebok Lux', 'Leggings de entrenamiento cómodos y opacos.', 45.00, 20, 'S', 'Azul', 'ropa_mujer.png', 'Reebok'),
(@id_acc, 'Gorra Reebok Active', 'Gorra ligera transpirable.', 18.00, 35, 'Única', 'Blanco', 'accesorios.png', 'Reebok'),
(@id_acc, 'Bolso Deportivo Reebok', 'Bolso amplio para equipo deportivo.', 50.00, 15, 'Única', 'Negro', 'accesorios.png', 'Reebok'),
(@id_acc, 'Calcetines Reebok Vector', 'Pack de calcetines invisibles.', 12.00, 40, 'M', 'Blanco', 'accesorios.png', 'Reebok'),

-- Converse
(@id_zap, 'Converse Chuck 70', 'La versión premium de las Chuck clásicas.', 85.00, 20, '41', 'Pergamino', 'zapatillas.png', 'Converse'),
(@id_zap, 'Converse Jack Purcell', 'Zapatillas de bádminton clásicas con la sonrisa en la puntera.', 70.00, 18, '40', 'Blanco', 'zapatillas.png', 'Converse'),
(@id_zap, 'Converse One Star', 'Zapatilla de ante con detalle de una estrella.', 75.00, 15, '39', 'Negro', 'zapatillas.png', 'Converse'),
(@id_zap, 'Converse Pro Leather', 'Estilo de baloncesto retro en piel.', 90.00, 12, '42', 'Blanco/Rojo', 'zapatillas.png', 'Converse'),
(@id_zap, 'Converse Chuck Taylor All Star Move', 'Plataforma ligera y audaz.', 85.00, 22, '38', 'Negro', 'zapatillas.png', 'Converse'),
(@id_hombre, 'Sudadera Converse Star Chevron', 'Sudadera con el logo icónico.', 55.00, 25, 'L', 'Gris Jaspeado', 'ropa_hombre.png', 'Converse'),
(@id_mujer, 'Camiseta Converse Chuck Taylor', 'Camiseta con el parche estampado.', 25.00, 30, 'M', 'Blanco', 'ropa_mujer.png', 'Converse'),
(@id_acc, 'Gorra Converse Tipoff', 'Gorra de béisbol de seis paneles.', 20.00, 35, 'Única', 'Negro', 'accesorios.png', 'Converse'),
(@id_acc, 'Mochila Converse Go 2', 'Mochila funcional con funda para portátil.', 40.00, 18, 'Única', 'Verde Oliva', 'accesorios.png', 'Converse'),
(@id_acc, 'Calcetines Converse Invisible', 'Calcetines bajos para llevar con zapatillas.', 10.00, 50, 'M', 'Blanco/Negro', 'accesorios.png', 'Converse');
