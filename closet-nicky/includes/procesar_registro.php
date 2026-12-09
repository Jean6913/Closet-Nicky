<?php
session_start();
// 1. Incluir la conexión a la base de datos (que ya tiene tu IP 10.109.197.19)
include __DIR__ . '/db.php';

// 2. Verificar si se enviaron los datos por POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Validar CAPTCHA (Suma de seguridad)
    $captcha_ingresado = isset($_POST['captcha']) ? intval($_POST['captcha']) : 0;
    if (!isset($_SESSION['captcha_respuesta']) || $captcha_ingresado !== $_SESSION['captcha_respuesta']) {
        die("<script>alert('Error de seguridad: Suma incorrecta.'); window.history.back();</script>");
    }
    unset($_SESSION['captcha_respuesta']);

    // Capturamos y sanitizamos los datos
    $nombre = mysqli_real_escape_string($conexion, $_POST['nombre']);
    $username = mysqli_real_escape_string($conexion, $_POST['username']);
    $email = mysqli_real_escape_string($conexion, $_POST['email']);
    $password_plana = $_POST['password'];
    
    // CAPTURAMOS EL DATO BIOMÉTRICO (FaceID/Huella) enviado desde el celular
    $biometria = isset($_POST['auth_data']) ? mysqli_real_escape_string($conexion, $_POST['auth_data']) : null;

    // Validar Username (solo letras, números y _)
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        die("<script>alert('Error: Username no válido.'); window.history.back();</script>");
    }

    // Cifrar la contraseña
    $password_hash = password_hash($password_plana, PASSWORD_DEFAULT);

    // 4. Crear la consulta SQL segura con Prepared Statements (Prevención Total de SQLi)
    $stmt = mysqli_prepare($conexion, "INSERT INTO usuarios (nombre, username, correo, password, webauthn_credential_id, aceptacion_privacidad) VALUES (?, ?, ?, ?, ?, 1)");
    mysqli_stmt_bind_param($stmt, "sssss", $nombre, $username, $email, $password_hash, $biometria);
    $ejecutado = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // 5. Ejecutar y enviar correo
    if ($ejecutado) {
        
        // Enviar correo de confirmación
        $asunto = '¡Bienvenido a El Clóset de Nicky!';
        $mensaje = "
        <!DOCTYPE html>
        <html lang='es'>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>Bienvenido a El Clóset de Nicky</title>
        </head>
        <body style='margin: 0; padding: 0; font-family: \"Helvetica Neue\", Helvetica, Arial, sans-serif; background-color: #000000;'>
            <table border='0' cellpadding='0' cellspacing='0' width='100%' style='padding: 40px 20px; background-color: #000000;'>
                <tr>
                    <td align='center'>
                        <table border='0' cellpadding='0' cellspacing='0' width='100%' style='max-width: 600px; background-color: #18181b; border-radius: 12px; overflow: hidden; border: 1px solid #27272a;'>
                            <!-- Encabezado -->
                            <tr>
                                <td align='center' style='padding: 40px 20px; background-color: #09090b; border-bottom: 2px solid #ec4899;'>
                                    <h1 style='margin: 0; color: #ffffff; font-size: 32px; font-weight: 800; letter-spacing: -1px;'>El Clóset de <span style='color: #ec4899;'>Nicky</span></h1>
                                </td>
                            </tr>
                            <!-- Cuerpo -->
                            <tr>
                                <td align='center' style='padding: 40px 30px;'>
                                    <h2 style='margin: 0 0 20px 0; color: #ffffff; font-size: 24px; font-weight: 600;'>¡Bienvenido/a, $nombre! ✨</h2>
                                    <p style='margin: 0 0 30px 0; color: #a1a1aa; font-size: 16px; line-height: 1.6;'>Estamos muy felices de tenerte con nosotros. Tu cuenta ha sido creada exitosamente y ya estás listo/a para descubrir las mejores colecciones y ofertas de moda.</p>
                                    
                                    <div style='background-color: rgba(236, 72, 153, 0.1); border-left: 4px solid #ec4899; padding: 20px; margin-bottom: 35px; text-align: left; border-radius: 0 8px 8px 0;'>
                                        <p style='margin: 0 0 5px 0; color: #ffffff; font-size: 16px; font-weight: bold;'>🛡️ Seguridad Biométrica Activada</p>
                                        <p style='margin: 0; color: #e4e4e7; font-size: 14px; line-height: 1.5;'>Tu FaceID / Huella dactilar ha sido vinculado correctamente. La próxima vez podrás iniciar sesión de forma rápida y segura sin contraseñas.</p>
                                    </div>

                                    <a href='https://closet-nicky-app.loca.lt/closet-nicky/public/login.html' style='display: inline-block; background-color: #ec4899; color: #ffffff; text-decoration: none; padding: 16px 36px; border-radius: 8px; font-weight: bold; font-size: 16px; text-transform: uppercase; letter-spacing: 1px;'>Empezar a Comprar</a>
                                </td>
                            </tr>
                            <!-- Pie de página -->
                            <tr>
                                <td align='center' style='padding: 25px; background-color: #09090b; border-top: 1px solid #27272a;'>
                                    <p style='margin: 0; color: #71717a; font-size: 13px;'>© " . date('Y') . " El Clóset de Nicky. Todos los derechos reservados.</p>
                                    <p style='margin: 8px 0 0 0; color: #52525b; font-size: 12px;'>Este es un correo generado automáticamente. Por favor, no respondas a este mensaje.</p>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </body>
        </html>";

        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $headers .= "From: El Closet de Nicky <valverdejeancarlos84@gmail.com>" . "\r\n";

        $correoEnviado = mail($email, $asunto, $mensaje, $headers);
        $alerta = $correoEnviado
            ? '¡Registro exitoso! Se ha enviado un correo de confirmación.'
            : '¡Registro exitoso! No se pudo enviar el correo en este servidor local.';

        if ($biometria) {
            $alerta = '¡Registro exitoso con FaceID/Huella! ' . ($correoEnviado ? 'Se envió un correo.' : '');
        }

        echo "<script>
                alert('$alerta');
                window.location.href = '../public/login.html';
              </script>";
    } else {
        if(mysqli_errno($conexion) == 1062) {
            echo "<script>alert('El correo o usuario ya existe.'); window.history.back();</script>";
        } else {
            echo "Error al registrar: " . mysqli_error($conexion);
        }
    }

    mysqli_close($conexion);
}
?>