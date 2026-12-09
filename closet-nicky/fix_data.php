<?php
// Solo permitir ejecución por línea de comandos (CLI) o administrador autenticado
if (php_sapi_name() !== 'cli') {
    session_start();
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        http_response_code(403);
        die("Acceso denegado: este script destructivo solo puede ejecutarse desde la terminal o por un administrador autenticado.");
    }
}

require_once __DIR__ . '/includes/db.php';
mysqli_set_charset($conexion, "utf8mb4");

// 1. Limpiar productos existentes
mysqli_query($conexion, "TRUNCATE TABLE productos");

// 2. Obtener IDs de categorías
$cat_ids = [];
$res = mysqli_query($conexion, "SELECT id, nombre FROM categorias");
while($row = mysqli_fetch_assoc($res)) {
    $cat_ids[strtolower($row['nombre'])] = $row['id'];
}

// Si falta alguna categoría, la creamos
$required_cats = ['hombre', 'mujer', 'zapatillas', 'accesorios'];
foreach ($required_cats as $rc) {
    if (!isset($cat_ids[$rc])) {
        $n = ucfirst($rc);
        mysqli_query($conexion, "INSERT INTO categorias (nombre) VALUES ('$n')");
        $cat_ids[$rc] = mysqli_insert_id($conexion);
    }
}

// 3. Definir Marcas y sus productos
$marcas = [
    'Nike', 'Adidas', 'Puma', 'Vans', 'New Balance', 
    'Converse', 'Jordan', 'Reebok', 'Tommy Hilfiger', 
    'Calvin Klein', 'Levi\'s', 'Under Armour'
];

$images = [
    'zapatillas' => [
        'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=400',
        'https://images.unsplash.com/photo-1608231387042-66d1773070a5?w=400',
        'https://images.unsplash.com/photo-1552346154-21d32810aba3?w=400',
        'https://images.unsplash.com/photo-1595950653106-6c9ebd614d3a?w=400'
    ],
    'hombre' => [
        'https://images.unsplash.com/photo-1516257984-b1b4d707412e?w=400',
        'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?w=400',
        'https://images.unsplash.com/photo-1556821840-3a63f95609a7?w=400'
    ],
    'mujer' => [
        'https://images.unsplash.com/photo-1515886657613-9f3515b0c78f?w=400',
        'https://images.unsplash.com/photo-1434389673661-8409ee6dc484?w=400',
        'https://images.unsplash.com/photo-1550639524-a6f58345a078?w=400'
    ],
    'accesorios' => [
        'https://images.unsplash.com/photo-1523206489230-c012c64b2b48?w=400',
        'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?w=400',
        'https://images.unsplash.com/photo-1584916201218-f4242ceb4809?w=400'
    ]
];

$productos_base = [
    'zapatillas' => ['Zapatillas Urbanas', 'Zapatillas Running Pro', 'Sneakers Classic', 'Botas Altas', 'Zapatillas Deportivas'],
    'hombre' => ['Pantalón Cargo', 'Hoodie Oversize', 'Camiseta Básica', 'Chaqueta Rompevientos', 'Jogger Deportivo'],
    'mujer' => ['Top Deportivo', 'Leggings Push Up', 'Chaqueta Cropped', 'Vestido Casual', 'Falda Plisada'],
    'accesorios' => ['Gorra Ajustable', 'Mochila Urbana', 'Bolso Cruzado', 'Gafas de Sol', 'Reloj Deportivo']
];

$stmt = mysqli_prepare($conexion, "INSERT INTO productos (categoria_id, nombre, descripcion, precio, stock, marca, colores_disponibles, tallas_disponibles, calificacion, numero_resenas, imagen, es_oferta, precio_oferta) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

$total_insertados = 0;

foreach ($marcas as $marca) {
    // Generaremos 12 productos por marca, distribuidos en las 4 categorías (3 por categoría)
    foreach (['zapatillas', 'hombre', 'mujer', 'accesorios'] as $cat_key) {
        $cat_id = $cat_ids[$cat_key];
        
        for ($i = 0; $i < 3; $i++) {
            $nombre = $productos_base[$cat_key][array_rand($productos_base[$cat_key])] . " " . $marca;
            $descripcion = "Excelente " . strtolower($nombre) . " de alta calidad.";
            $precio = rand(30, 150) + 0.99;
            $stock = rand(10, 50);
            $color = "Negro,Blanco,Gris";
            $talla = $cat_key == 'zapatillas' ? '38,39,40,41,42' : ($cat_key == 'accesorios' ? 'Única' : 'S,M,L,XL');
            $calif = rand(40, 50) / 10;
            $resenas = rand(10, 500);
            $img = $images[$cat_key][array_rand($images[$cat_key])];
            
            // 20% de probabilidad de ser oferta
            $es_oferta = (rand(1, 100) <= 20) ? 1 : 0;
            $precio_oferta = $es_oferta ? ($precio * 0.75) : null;

            mysqli_stmt_bind_param($stmt, "issdisssdisdd", $cat_id, $nombre, $descripcion, $precio, $stock, $marca, $color, $talla, $calif, $resenas, $img, $es_oferta, $precio_oferta);
            mysqli_stmt_execute($stmt);
            $total_insertados++;
        }
    }
}

echo "Proceso completado. Se insertaron $total_insertados productos con imágenes y categorías correctas en UTF-8.";
?>
