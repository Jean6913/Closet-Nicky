<?php
require_once __DIR__ . '/db.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
    exit;
}

$email = trim($_POST['email'] ?? '');

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Por favor ingresa un correo electrónico válido.']);
    exit;
}

// Usar sentencia preparada
$stmt = mysqli_prepare($conexion, "SELECT id FROM usuarios WHERE correo = ?");
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
mysqli_stmt_close($stmt);

if ($res && mysqli_num_rows($res) > 0) {
    $token = bin2hex(random_bytes(32));

    // Guardar token en bd eliminando tokens previos para este correo
    $del = mysqli_prepare($conexion, "DELETE FROM password_resets WHERE email = ?");
    mysqli_stmt_bind_param($del, "s", $email);
    mysqli_stmt_execute($del);
    mysqli_stmt_close($del);

    $ins = mysqli_prepare($conexion, "INSERT INTO password_resets (email, token) VALUES (?, ?)");
    mysqli_stmt_bind_param($ins, "ss", $email, $token);
    mysqli_stmt_execute($ins);
    mysqli_stmt_close($ins);

    $protocol  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host_url  = $protocol . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    $base_path = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/closet-nicky/includes')), '/');
    $enlace    = $host_url . $base_path . '/public/restablecer.php?token=' . urlencode($token);

    $asunto  = "Restablecer contraseña - El Clóset de Nicky";
    $mensaje = "Hola,\n\nHemos recibido una solicitud para restablecer la contraseña de tu cuenta.\nHaz clic en el siguiente enlace para crear una nueva contraseña:\n\n" . $enlace . "\n\nSi no solicitaste este cambio, puedes ignorar este correo.\n";
    $headers = "From: El Clóset de Nicky <soporte@closetnicky.com>\r\nContent-Type: text/plain; charset=UTF-8\r\n";
    @mail($email, $asunto, $mensaje, $headers);
}

// Mensaje genérico para evitar enumeración de usuarios
echo json_encode([
    'success' => true,
    'message' => 'Si el correo está registrado en nuestro sistema, recibirás un enlace de recuperación.'
]);
mysqli_close($conexion);
?>
