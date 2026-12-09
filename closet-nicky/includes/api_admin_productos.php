<?php
session_start();

// Verificar que es admin
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(403);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

require_once __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];

// ─── GET: Listar productos ───────────────────────────────────────────────────
if ($method === 'GET') {
    $sql = "SELECT p.*, c.nombre AS categoria_nombre
            FROM productos p
            LEFT JOIN categorias c ON p.categoria_id = c.id
            ORDER BY p.id DESC";
    $res = mysqli_query($conexion, $sql);
    $productos = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $productos[] = [
            'id'          => intval($row['id']),
            'nombre'      => $row['nombre'],
            'descripcion' => $row['descripcion'],
            'precio'      => floatval($row['precio']),
            'precio_oferta' => $row['precio_oferta'] ? floatval($row['precio_oferta']) : null,
            'es_oferta'   => intval($row['es_oferta'] ?? 0),
            'stock'       => intval($row['stock']),
            'talla'       => $row['tallas_disponibles'] ?? $row['talla'] ?? '',
            'color'       => $row['colores_disponibles'] ?? $row['color'] ?? '',
            'imagen'      => $row['imagen'],
            'marca'       => $row['marca'],
            'categoria_id'=> intval($row['categoria_id']),
            'categoria'   => $row['categoria_nombre'],
        ];
    }
    echo json_encode($productos);
    exit;
}

// ─── POST: Crear producto ────────────────────────────────────────────────────
if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) $data = $_POST;

    $nombre       = mysqli_real_escape_string($conexion, trim($data['nombre'] ?? ''));
    $descripcion  = mysqli_real_escape_string($conexion, trim($data['descripcion'] ?? ''));
    $precio       = floatval($data['precio'] ?? 0);
    $precio_oferta = !empty($data['precio_oferta']) ? floatval($data['precio_oferta']) : 'NULL';
    $es_oferta    = !empty($data['precio_oferta']) ? 1 : 0;
    $stock        = intval($data['stock'] ?? 0);
    $talla        = mysqli_real_escape_string($conexion, trim($data['talla'] ?? 'Única'));
    $color        = mysqli_real_escape_string($conexion, trim($data['color'] ?? 'Único'));
    $imagen       = mysqli_real_escape_string($conexion, trim($data['imagen'] ?? ''));
    $marca        = mysqli_real_escape_string($conexion, trim($data['marca'] ?? 'Nicky'));
    $categoria_id = intval($data['categoria_id'] ?? 1);

    if (empty($nombre) || $precio <= 0 || $categoria_id <= 0) {
        echo json_encode(['error' => 'Datos incompletos: nombre, precio y categoría son obligatorios']);
        exit;
    }

    $precio_oferta_sql = is_numeric($precio_oferta) ? $precio_oferta : 'NULL';

    $sql = "INSERT INTO productos (categoria_id, nombre, descripcion, precio, precio_oferta, es_oferta, stock, talla, tallas_disponibles, color, colores_disponibles, imagen, marca)
            VALUES ($categoria_id, '$nombre', '$descripcion', $precio, $precio_oferta_sql, $es_oferta, $stock, '$talla', '$talla', '$color', '$color', '$imagen', '$marca')";

    if (mysqli_query($conexion, $sql)) {
        echo json_encode(['success' => true, 'id' => mysqli_insert_id($conexion)]);
    } else {
        echo json_encode(['error' => mysqli_error($conexion)]);
    }
    exit;
}

// ─── PUT: Actualizar producto ────────────────────────────────────────────────
if ($method === 'PUT') {
    $data = json_decode(file_get_contents('php://input'), true);

    $id           = intval($data['id'] ?? 0);
    $nombre       = mysqli_real_escape_string($conexion, trim($data['nombre'] ?? ''));
    $descripcion  = mysqli_real_escape_string($conexion, trim($data['descripcion'] ?? ''));
    $precio       = floatval($data['precio'] ?? 0);
    $precio_oferta = !empty($data['precio_oferta']) ? floatval($data['precio_oferta']) : null;
    $es_oferta    = !empty($data['precio_oferta']) ? 1 : 0;
    $stock        = intval($data['stock'] ?? 0);
    $talla        = mysqli_real_escape_string($conexion, trim($data['talla'] ?? 'Única'));
    $color        = mysqli_real_escape_string($conexion, trim($data['color'] ?? 'Único'));
    $imagen       = mysqli_real_escape_string($conexion, trim($data['imagen'] ?? ''));
    $marca        = mysqli_real_escape_string($conexion, trim($data['marca'] ?? 'Nicky'));
    $categoria_id = intval($data['categoria_id'] ?? 1);

    if ($id <= 0 || empty($nombre) || $precio <= 0) {
        echo json_encode(['error' => 'Datos inválidos']);
        exit;
    }

    $precio_oferta_sql = $precio_oferta !== null ? $precio_oferta : 'NULL';

    $sql = "UPDATE productos SET
                categoria_id         = $categoria_id,
                nombre               = '$nombre',
                descripcion          = '$descripcion',
                precio               = $precio,
                precio_oferta        = $precio_oferta_sql,
                es_oferta            = $es_oferta,
                stock                = $stock,
                talla                = '$talla',
                tallas_disponibles   = '$talla',
                color                = '$color',
                colores_disponibles  = '$color',
                imagen               = '$imagen',
                marca                = '$marca'
            WHERE id = $id";

    if (mysqli_query($conexion, $sql)) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['error' => mysqli_error($conexion)]);
    }
    exit;
}

// ─── DELETE: Eliminar producto ───────────────────────────────────────────────
if ($method === 'DELETE') {
    $data = json_decode(file_get_contents('php://input'), true);
    $id   = intval($data['id'] ?? $_GET['id'] ?? 0);

    if ($id <= 0) {
        echo json_encode(['error' => 'ID inválido']);
        exit;
    }

    if (mysqli_query($conexion, "DELETE FROM productos WHERE id = $id")) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['error' => mysqli_error($conexion)]);
    }
    exit;
}

echo json_encode(['error' => 'Método no permitido']);
?>
