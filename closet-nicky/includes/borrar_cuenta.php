<?php
session_start();
require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die("Método no permitido. La eliminación de cuenta requiere una confirmación POST segura.");
}

if (isset($_SESSION['usuario_id'])) {
    $id = intval($_SESSION['usuario_id']);
    
    $stmt = mysqli_prepare($conexion, "DELETE FROM usuarios WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    
    session_unset();
    session_destroy();
}

header('Location: ../public/index.html?cuenta_eliminada=1');
exit();
?>
