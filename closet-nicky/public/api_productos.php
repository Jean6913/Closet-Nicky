<?php
require_once __DIR__ . '/../includes/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

$categoria  = isset($_GET['categoria']) ? trim($_GET['categoria']) : '';
$marca      = isset($_GET['marca'])     ? trim($_GET['marca'])     : '';
$buscar     = isset($_GET['buscar'])    ? trim($_GET['buscar'])    : '';
$precio_min = isset($_GET['precio_min']) ? floatval($_GET['precio_min']) : 0;
$precio_max = isset($_GET['precio_max']) ? floatval($_GET['precio_max']) : 0;
$oferta     = isset($_GET['ofertas'])   ? intval($_GET['ofertas']) : 0;

$where  = ['1 = 1'];
$params = [];
$types  = '';

if ($categoria !== '') {
    $where[]  = 'c.nombre = ?';
    $params[] = $categoria;
    $types   .= 's';
}
if ($marca !== '') {
    $where[]  = 'p.marca = ?';
    $params[] = $marca;
    $types   .= 's';
}
if ($buscar !== '') {
    $where[]  = 'p.nombre LIKE ?';
    $params[] = "%$buscar%";
    $types   .= 's';
}
if ($precio_min > 0) {
    $where[]  = 'p.precio >= ?';
    $params[] = $precio_min;
    $types   .= 'd';
}
if ($precio_max > 0) {
    $where[]  = 'p.precio <= ?';
    $params[] = $precio_max;
    $types   .= 'd';
}
if ($oferta > 0) {
    $where[]  = 'p.es_oferta = 1';
}

$sql = "SELECT p.*, c.nombre AS category
        FROM productos p
        LEFT JOIN categorias c ON p.categoria_id = c.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY p.id DESC";

if (!empty($params)) {
    $stmt = mysqli_prepare($conexion, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
} else {
    $res = mysqli_query($conexion, $sql);
}

if (!$res) {
    echo json_encode(['error' => mysqli_error($conexion)]);
    exit;
}

$productos = [];
while ($row = mysqli_fetch_assoc($res)) {
    $img = $row['imagen'] ?? 'zapatillas.png';
    
    $productos[] = [
        'id'                  => intval($row['id']),
        'name'                => $row['nombre'],
        'description'         => $row['descripcion'],
        'price'               => floatval($row['precio']),
        'originalPrice'       => floatval($row['precio']), // Para retrocompatibilidad
        'precio_oferta'       => $row['precio_oferta'] ? floatval($row['precio_oferta']) : null,
        'es_oferta'           => intval($row['es_oferta'] ?? 0),
        'rating'              => floatval($row['calificacion'] ?? 4.5),
        'reviews'             => intval($row['numero_resenas'] ?? 0),
        'category'            => $row['category'] ?? 'General',
        'image'               => $img,
        'talla'               => $row['tallas_disponibles'] ?? ($row['talla'] ?? 'Única'),
        'color'               => $row['colores_disponibles'] ?? ($row['color'] ?? 'Único'),
        'stock'               => intval($row['stock'] ?? 0),
        'marca'               => $row['marca'] ?? 'Nicky'
    ];
}

echo json_encode($productos);
?>
