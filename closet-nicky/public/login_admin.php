<?php
session_start();
require_once '../includes/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = mysqli_real_escape_string($conexion, $_POST['email']);
    $password_ingresada = $_POST['password'];

    // Buscamos al usuario por su correo con Prepared Statements
    if ($email === 'admin@elclosetdenicky.com') {
        $stmt = mysqli_prepare($conexion, "SELECT * FROM usuarios WHERE correo = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $usuario = mysqli_fetch_assoc($resultado);
        mysqli_stmt_close($stmt);

        if ($usuario && password_verify($password_ingresada, $usuario['password'])) {
            // Contraseña correcta para el administrador
            $_SESSION['admin_logged_in'] = true;
            header("Location: admin.php");
            exit(); 
        } else {
            $error = 'Credenciales incorrectas.';
        }
    } else {
        $error = 'Acceso denegado. Este correo no tiene privilegios de administrador.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Acceso Administrativo | El Clóset de Nicky</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        body { background-color: #000; color: #fff; font-family: 'Inter', sans-serif; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; }
        .auth-container { background: #121212; padding: 40px; border-radius: 12px; width: 100%; max-width: 400px; border: 1px solid #333; text-align: center; }
        h1 { margin-bottom: 20px; font-size: 1.8rem; }
        .input-group { margin-bottom: 20px; text-align: left; }
        .input-group label { display: block; margin-bottom: 5px; font-size: 0.85rem; color: #ccc; }
        .input-group input { width: 100%; padding: 12px; border-radius: 6px; border: 1px solid #333; background: #1a1a1a; color: #fff; box-sizing: border-box; }
        .btn { width: 100%; padding: 12px; border-radius: 6px; border: none; background: #ff007f; color: #fff; font-weight: bold; cursor: pointer; transition: 0.3s; font-size: 1rem;}
        .btn:hover { background: #d00068; }
        .msg { padding: 15px; border-radius: 6px; margin-bottom: 20px; text-align: left;}
        .msg.error { background: rgba(239, 68, 68, 0.1); border: 1px solid #ef4444; color: #ef4444; }
    </style>
</head>
<body>
    <div class="auth-container">
        <h1>Control de <span style="color:#ff007f">Seguridad</span></h1>
        <p style="color:#888; font-size:0.9rem; margin-bottom: 30px;">Por favor, re-ingresa tus credenciales maestras para acceder al panel administrativo.</p>
        
        <?php if ($error): ?>
            <div class="msg error"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST" action="login_admin.php">
            <div class="input-group">
                <label>Correo de Administrador</label>
                <input type="email" name="email" required>
            </div>
            <div class="input-group">
                <label>Contraseña</label>
                <input type="password" name="password" required>
            </div>
            <button type="submit" class="btn">Acceder al Panel</button>
        </form>
        <div style="margin-top: 20px;">
            <a href="index.html" style="color:#ff007f; text-decoration:none; font-size:0.85rem;">← Volver a la tienda</a>
        </div>
    </div>
</body>
</html>
