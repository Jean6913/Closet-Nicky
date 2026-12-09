<?php
// Solo permitir ejecución por línea de comandos (CLI) o administrador autenticado
if (php_sapi_name() !== 'cli') {
    session_start();
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        http_response_code(403);
        die("Acceso denegado: este script de mantenimiento solo puede ejecutarse desde la terminal o por un administrador autenticado.");
    }
}

require_once __DIR__ . '/includes/db.php';

$email = 'admin@elclosetdenicky.com';
$password = 'Admin1234';
$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = mysqli_prepare($conexion, "DELETE FROM usuarios WHERE correo = ?");
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

$stmt_ins = mysqli_prepare($conexion, "INSERT INTO usuarios (nombre, username, correo, password) VALUES ('Administrador', 'admin', ?, ?)");
mysqli_stmt_bind_param($stmt_ins, "ss", $email, $hash);
if (mysqli_stmt_execute($stmt_ins)) {
    echo "Admin configurado exitosamente: $email\n";
} else {
    echo "Error al crear admin: " . mysqli_error($conexion) . "\n";
}
mysqli_stmt_close($stmt_ins);
?>
