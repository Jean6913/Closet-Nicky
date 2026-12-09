<?php
session_start();
header('Content-Type: application/json');

if (isset($_SESSION['usuario_id']) && isset($_SESSION['nombre'])) {
    echo json_encode([
        'logged_in' => true,
        'id' => $_SESSION['usuario_id'],
        'nombre' => $_SESSION['nombre'],
        'is_admin' => isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true
    ]);
} else {
    echo json_encode(['logged_in' => false]);
}
?>
