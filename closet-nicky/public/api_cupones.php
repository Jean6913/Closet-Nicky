<?php
require_once __DIR__ . '/../includes/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$codigo = isset($input['codigo']) ? trim(strtoupper($input['codigo'])) : '';

if (empty($codigo)) {
    echo json_encode(['success' => false, 'message' => 'Código de cupón vacío']);
    exit;
}

$sql = "SELECT c.*, m.nombre AS marca_nombre 
        FROM cupones c 
        LEFT JOIN marcas m ON c.marca_id = m.id 
        WHERE c.codigo = ? AND c.activo = 1";
$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, 's', $codigo);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

if ($row = mysqli_fetch_assoc($res)) {
    echo json_encode([
        'success' => true,
        'cupon'   => [
            'codigo' => $row['codigo'],
            'tipo'   => $row['tipo'],
            'valor'  => floatval($row['valor']),
            'marca'  => $row['marca_nombre']
        ],
        'message' => 'Cupón aplicado con éxito.'
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Cupón inválido o inactivo.']);
}
?>
