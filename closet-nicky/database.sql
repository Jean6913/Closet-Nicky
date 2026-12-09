-- Base de datos para El Clóset de Nicky

CREATE DATABASE IF NOT EXISTS `closet-nicky` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `closet-nicky`;

-- Estructura de la tabla `usuarios`
CREATE TABLE IF NOT EXISTS `usuarios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(150) NOT NULL,
  `username` varchar(50) NOT NULL,
  `correo` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `aceptacion_privacidad` tinyint(1) NOT NULL DEFAULT 1,
  `ultimo_acceso` datetime DEFAULT NULL,
  
  -- Campos para WebAuthn (FaceID / Huella Dactilar)
  `webauthn_credential_id` text DEFAULT NULL,
  `webauthn_public_key` text DEFAULT NULL,

  PRIMARY KEY (`id`),
  UNIQUE KEY `correo_unico` (`correo`),
  UNIQUE KEY `username_unico` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Estructura de la tabla `pedidos`
CREATE TABLE IF NOT EXISTS `pedidos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario_id` int(11) DEFAULT NULL,
  `nombre_cliente` varchar(150) NOT NULL,
  `telefono` varchar(20) NOT NULL,
  `provincia` varchar(100) NOT NULL,
  `distrito` varchar(100) NOT NULL,
  `direccion` text NOT NULL,
  `metodo_envio` varchar(100) NOT NULL,
  `metodo_pago` varchar(50) NOT NULL,
  `total` decimal(10,2) NOT NULL,
  `fecha_pedido` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_usuario` (`usuario_id`),
  CONSTRAINT `fk_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Estructura de la tabla `categorias`
CREATE TABLE IF NOT EXISTS `categorias` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Estructura de la tabla `productos`
CREATE TABLE IF NOT EXISTS `productos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `categoria_id` int(11) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `precio` decimal(10,2) NOT NULL,
  `stock` int(11) NOT NULL DEFAULT 0,
  `talla` varchar(50) DEFAULT NULL,
  `color` varchar(50) DEFAULT NULL,
  `imagen` varchar(255) DEFAULT NULL,
  `marca` varchar(100) DEFAULT 'Nicky',
  PRIMARY KEY (`id`),
  KEY `fk_categoria` (`categoria_id`),
  CONSTRAINT `fk_categoria` FOREIGN KEY (`categoria_id`) REFERENCES `categorias` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Inserción de categorías de prueba
INSERT INTO `categorias` (`nombre`) VALUES 
('Hombre'), 
('Mujer'), 
('Zapatillas'),
('Accesorios');

-- Inserción de productos de prueba
INSERT INTO `productos` (`categoria_id`, `nombre`, `descripcion`, `precio`, `stock`, `talla`, `color`, `imagen`) VALUES
(2, 'Blusa Rosa Estilo Coquette', 'Hermosa blusa rosa con detalles en blanco, perfecta para el estilo de El Clóset de Nicky.', 25.50, 15, 'M', 'Rosa', 'img/blusa_rosa.jpg'),
(3, 'Zapatillas Blancas Clásicas', 'Zapatillas cómodas y versátiles para cualquier ocasión.', 45.00, 20, '38', 'Blanco', 'img/zapatillas_blancas.jpg'),
(1, 'Camisa Oxford Slim Fit', 'Camisa elegante para hombre, ideal para eventos formales o la oficina.', 35.00, 40, 'L', 'Celeste', 'img/camisa_oxford.jpg'),
(1, 'Pantalón Chino Clásico', 'Pantalón versátil en corte recto para un look casual y cómodo.', 45.99, 25, '32', 'Khaki', 'img/pantalon_chino.jpg'),
(1, 'Chaqueta de Cuero Sintético', 'Chaqueta estilo biker para hombre, perfecta para salidas nocturnas.', 75.00, 10, 'M', 'Negro', 'img/chaqueta_cuero.jpg'),
(1, 'Suéter de Hilo Ligero', 'Suéter ligero para climas de entretiempo.', 28.00, 30, 'M', 'Gris', 'img/sueter_hilo.jpg'),
(2, 'Vestido Floral de Verano', 'Vestido ligero con estampado de flores, ideal para días soleados.', 29.99, 30, 'S', 'Multicolor', 'img/vestido_floral.jpg'),
(2, 'Top Halter de Seda', 'Top elegante con cuello halter, suave al tacto.', 22.50, 18, 'M', 'Rosa', 'img/top_seda.jpg'),
(2, 'Jeans Mom Fit Tiro Alto', 'Pantalón de mezclilla cómodo con ajuste clásico de los 90s.', 40.00, 35, '28', 'Azul Claro', 'img/jeans_mom.jpg'),
(2, 'Conjunto Coquette Elegante', 'Conjunto de dos piezas con lazos característicos de la marca.', 55.00, 12, 'M', 'Beige', 'img/conjunto_coquette.jpg'),
(3, 'Zapatillas Running Pro', 'Zapatillas deportivas ligeras con suela absorbente de impactos.', 65.00, 50, '42', 'Gris', 'img/running_pro.jpg'),
(3, 'Zapatillas Urbanas Altas', 'Zapatillas de corte alto con estilo urbano y suela gruesa.', 55.00, 20, '40', 'Negro', 'img/zapatillas_altas.jpg'),
(3, 'Zapatillas Casuales de Lona', 'Zapatillas básicas para el día a día, combinan con todo.', 30.00, 60, '39', 'Rojo', 'img/zapatillas_lona.jpg'),
(3, 'Zapatillas Chunky Nicky', 'Zapatillas Chunky exclusivas con detalles en rosa nicky.', 70.00, 15, '38', 'Rosa', 'img/chunky_nicky.jpg'),
(4, 'Reloj Minimalista Negro', 'Reloj de pulsera con diseño minimalista y correa de cuero genuino.', 45.00, 15, 'Única', 'Negro', 'img/reloj_negro.jpg'),
(4, 'Gafas de Sol Cat Eye', 'Gafas de sol con protección UV400, estilo retro.', 18.00, 45, 'Única', 'Carey', 'img/gafas_cateye.jpg'),
(4, 'Collar con Dije de Corazón', 'Collar delicado bañado en oro, ideal para regalar.', 25.00, 20, 'Única', 'Oro', 'img/collar_corazon.jpg'),
(4, 'Bolso Cruzado de Cuero', 'Bolso mediano cruzado, ideal para llevar lo esencial con estilo.', 35.00, 10, 'Única', 'Café', 'img/bolso_cruzado.jpg');
