<?php
require_once '../includes/db.php';
$token = $_GET['token'] ?? '';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token_post = $_POST['token'] ?? '';
    $pass1 = $_POST['pass1'] ?? '';
    $pass2 = $_POST['pass2'] ?? '';
    
    if ($pass1 !== $pass2) {
        $error = "Las contraseñas no coinciden.";
    } elseif (strlen($pass1) < 6) {
        $error = "La contraseña debe tener al menos 6 caracteres.";
    } else {
        $stmt_tok = mysqli_prepare($conexion, "SELECT email FROM password_resets WHERE token = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt_tok, "s", $token_post);
        mysqli_stmt_execute($stmt_tok);
        $res = mysqli_stmt_get_result($stmt_tok);
        
        if ($row = mysqli_fetch_assoc($res)) {
            $email = $row['email'];
            $hash = password_hash($pass1, PASSWORD_DEFAULT);
            mysqli_stmt_close($stmt_tok);
            
            $stmt_up = mysqli_prepare($conexion, "UPDATE usuarios SET password = ? WHERE correo = ?");
            mysqli_stmt_bind_param($stmt_up, "ss", $hash, $email);
            mysqli_stmt_execute($stmt_up);
            mysqli_stmt_close($stmt_up);

            $stmt_del = mysqli_prepare($conexion, "DELETE FROM password_resets WHERE email = ?");
            mysqli_stmt_bind_param($stmt_del, "s", $email);
            mysqli_stmt_execute($stmt_del);
            mysqli_stmt_close($stmt_del);
            
            $success = "Contraseña actualizada exitosamente. Ya puedes iniciar sesión.";
        } else {
            mysqli_stmt_close($stmt_tok);
            $error = "Token inválido o expirado.";
        }
    }
} else {
    if (empty($token)) {
        $error = "Token no proporcionado.";
    } else {
        $stmt_chk = mysqli_prepare($conexion, "SELECT id FROM password_resets WHERE token = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt_chk, "s", $token);
        mysqli_stmt_execute($stmt_chk);
        $res = mysqli_stmt_get_result($stmt_chk);
        if (mysqli_num_rows($res) == 0) {
            $error = "Token inválido o expirado.";
        }
        mysqli_stmt_close($stmt_chk);
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Nueva Contraseña | El Clóset de Nicky</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        body { background-color: #000; color: #fff; font-family: 'Inter', sans-serif; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; }
        .auth-container { background: #121212; padding: 40px; border-radius: 12px; width: 100%; max-width: 400px; border: 1px solid #333; text-align: center; }
        h1 { margin-bottom: 20px; font-size: 1.8rem; }
        .input-group { margin-bottom: 20px; text-align: left; }
        .input-group label { display: block; margin-bottom: 5px; font-size: 0.85rem; color: #ccc; }
        .input-group input { width: 100%; padding: 12px; border-radius: 6px; border: 1px solid #333; background: #1a1a1a; color: #fff; box-sizing: border-box; }
        .btn { width: 100%; padding: 12px; border-radius: 6px; border: none; background: #ff007f; color: #fff; font-weight: bold; cursor: pointer; transition: 0.3s; }
        .btn:hover { background: #d00068; }
        .msg { padding: 15px; border-radius: 6px; margin-bottom: 20px; text-align: left;}
        .msg.success { background: rgba(74, 222, 128, 0.1); border: 1px solid #4ade80; color: #4ade80; }
        .msg.error { background: rgba(239, 68, 68, 0.1); border: 1px solid #ef4444; color: #ef4444; }
    </style>
</head>
<body>
    <div class="auth-container">
        <h1>Nueva <span style="color:#ff007f">Contraseña</span></h1>
        
        <?php if ($error): ?>
            <div class="msg error"><?= $error ?></div>
            <a href="olvide_contrasena.html" style="color:#ff007f">Volver a intentar</a>
        <?php elseif ($success): ?>
            <div class="msg success"><?= $success ?></div>
            <a href="login.html" class="btn" style="display:inline-block; text-decoration:none;">Ir al Login</a>
        <?php else: ?>
            <form method="POST" action="restablecer.php">
                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                <div class="input-group">
                    <label>Nueva Contraseña</label>
                    <input type="password" name="pass1" required minlength="6">
                </div>
                <div class="input-group">
                    <label>Confirmar Contraseña</label>
                    <input type="password" name="pass2" required minlength="6">
                </div>
                <button type="submit" class="btn">Actualizar Contraseña</button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
