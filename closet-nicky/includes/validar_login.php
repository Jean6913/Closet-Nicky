<?php
session_start();
require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../public/login.html");
    exit();
}

$login_input = trim($_POST['email'] ?? '');
$password_ingresada = $_POST['password'] ?? '';

if (empty($login_input) || empty($password_ingresada)) {
    echo "<script>alert('Por favor completa todos los campos.'); window.location.href='../public/login.html';</script>";
    exit();
}

// Búsqueda segura por Correo o Nombre de Usuario mediante Prepared Statements
$stmt = mysqli_prepare($conexion, "SELECT * FROM usuarios WHERE correo = ? OR username = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "ss", $login_input, $login_input);
mysqli_stmt_execute($stmt);
$resultado = mysqli_stmt_get_result($stmt);
$usuario = mysqli_fetch_assoc($resultado);
mysqli_stmt_close($stmt);

if ($usuario && password_verify($password_ingresada, $usuario['password'])) {
    $_SESSION['usuario_id'] = intval($usuario['id']);
    $_SESSION['nombre']     = $usuario['nombre'];
    $_SESSION['username']   = $usuario['username'] ?? '';
    $_SESSION['correo']     = $usuario['correo'];
    
    // Actualizamos el último acceso de forma segura
    $id_user = intval($usuario['id']);
    $stmt_up = mysqli_prepare($conexion, "UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = ?");
    mysqli_stmt_bind_param($stmt_up, "i", $id_user);
    mysqli_stmt_execute($stmt_up);
    mysqli_stmt_close($stmt_up);

    // Verificamos si es administrador
    if ($usuario['correo'] === 'admin@elclosetdenicky.com') {
        $_SESSION['is_admin'] = true;
        $_SESSION['admin_logged_in'] = true;
    }

    header("Location: ../public/index.html");
    exit();
} else {
    echo "<script>alert('Correo, usuario o contraseña incorrectos. Intenta de nuevo.'); window.location.href='../public/login.html';</script>";
    exit();
}
?>