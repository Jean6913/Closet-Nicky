<?php
require_once __DIR__ . '/../includes/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

$sql = "SELECT * FROM marcas ORDER BY nombre ASC";
$res = mysqli_query($conexion, $sql);

if (!$res) {
    echo json_encode(['error' => mysqli_error($conexion)]);
    exit;
}

$marcas = [];
while ($row = mysqli_fetch_assoc($res)) {
    $marcas[] = [
        'id'          => intval($row['id']),
        'nombre'      => $row['nombre'],
        'logo'        => $row['logo'],
        'banner'      => $row['banner'],
        'descripcion' => $row['descripcion']
    ];
}

echo json_encode($marcas);
?>
