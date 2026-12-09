<?php
// 1. PRIMERA LÍNEA: Iniciar sesión antes de cualquier etiqueta HTML
if(!isset($_SESSION)) { 
    session_start(); 
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - El Clóset de Nicky</title>
    <link rel="stylesheet" href="styles.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .registro-page {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: calc(100vh - 64px); 
            background-color: #000;
            padding: 2rem;
        }
        .registro-card {
            background-color: rgba(24, 24, 27, 0.5);
            border: 1px solid #27272a;
            border-radius: 0.5rem;
            padding: 2.5rem;
            width: 100%;
            max-width: 450px;
            transition: border-color 0.3s;
        }
        .registro-card:hover {
            border-color: rgba(236, 72, 153, 0.5);
        }
        .input-group {
            margin-bottom: 1.5rem;
        }
        .input-field {
            width: 100%;
            background-color: #0f172a; 
            border: 1px solid #27272a;
            padding: 0.8rem 1rem;
            border-radius: 0.5rem;
            color: #fff;
            outline: none;
            transition: border-color 0.3s;
        }
        .input-field:focus {
            border-color: #ec4899;
        }
        .ley-check-container {
            display: flex;
            gap: 0.75rem;
            align-items: flex-start;
            margin-bottom: 2rem;
            color: #a1a1aa;
            font-size: 0.875rem;
        }
        .ley-check-container input[type="checkbox"] {
            accent-color: #ec4899;
            margin-top: 0.25rem;
        }
        .login-link {
            text-align: center;
            margin-top: 1.5rem;
            color: #a1a1aa;
            font-size: 0.875rem;
        }
        .text-pink { color: #ec4899; }
        .btn-primary {
            background-color: #ec4899;
            color: white;
            border: none;
            padding: 0.8rem;
            border-radius: 0.5rem;
            cursor: pointer;
            font-weight: bold;
            transition: background 0.3s;
            width: 100%;
        }
        .btn-primary:hover {
            background-color: #be185d;
        }
        .captcha-box {
            background: #27272a;
            padding: 0.8rem;
            border-radius: 0.5rem;
            color: #ec4899;
            font-weight: bold;
            font-size: 1.2rem;
            border: 1px solid #3f3f46;
        }
    </style>
</head>
<body>

    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-content">
                <div class="logo">
                    <a href="index.html" style="text-decoration: none; color: inherit;">
                        <h1>El Clóset de <span class="text-pink">Nicky</span></h1>
                    </a>
                </div>
                <div class="nav-icons">
                    <a href="index.html" class="icon-btn" title="Volver al inicio">
                        <i class="fas fa-arrow-left"></i>
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <main class="registro-page" style="margin-top: 64px;">
        <div class="registro-card">
            <div class="section-header" style="margin-bottom: 2rem;">
                <p class="section-label" style="color: #a1a1aa;">Bienvenido</p>
                <h2 class="section-title" style="font-size: 1.75rem; color: #fff;">Crear una <span class="text-pink">Cuenta</span></h2>
            </div>

            <form action="../includes/procesar_registro.php" method="POST" id="formRegistro">
                
                <div class="input-group">
                    <label style="display: block; margin-bottom: 0.5rem; color: #fff;">Nombre Completo</label>
                    <input type="text" name="nombre" class="input-field" placeholder="Ej. Juan Pérez" required autocomplete="name">
                </div>

                <div class="input-group">
                    <label style="display: block; margin-bottom: 0.5rem; color: #fff;">Nombre de Usuario</label>
                    <input type="text" name="username" class="input-field" placeholder="ej. juan_perez" pattern="^[a-zA-Z0-9_]+$" title="Solo letras, números y guiones bajos (_)" required autocomplete="username">
                </div>

                <div class="input-group">
                    <label style="display: block; margin-bottom: 0.5rem; color: #fff;">Correo Electrónico</label>
                    <input type="email" name="email" class="input-field" placeholder="correo@ejemplo.com" required autocomplete="email">
                </div>

                <div class="input-group">
                    <label style="display: block; margin-bottom: 0.5rem; color: #fff;">Contraseña</label>
                    <input type="password" name="password" class="input-field" placeholder="••••••••" required autocomplete="new-password">
                </div>

                <div class="input-group">
                    <label style="display: block; margin-bottom: 0.5rem; color: #fff;">Seguridad: Resuelve la suma</label>
                    <div style="display: flex; gap: 1rem; align-items: center;">
                        <div class="captcha-box">
                            <?php 
                                // Generamos los números aleatorios
                                $n1 = rand(1, 9);
                                $n2 = rand(1, 9);
                                // Guardamos la respuesta en la sesión para validarla después
                                $_SESSION['captcha_respuesta'] = $n1 + $n2;
                                echo "$n1 + $n2 = ?";
                            ?>
                        </div>
                        <input type="number" name="captcha" class="input-field" placeholder="?" required style="width: 100px;">
                    </div>
                </div>

                <div class="ley-check-container">
    <input type="checkbox" id="ley81" name="ley81" required>
    <label for="ley81">
        He leído y acepto el tratamiento de mis datos personales conforme a la 
        <a href="legal.html#ley81" target="_blank" class="link-terminos"><strong>Ley 81 de Panamá</strong></a> 
        y la <a href="legal.html" target="_blank" class="link-terminos">política de privacidad de El Clóset de Nicky</a>.
    </label>
</div>

                <div class="ley-check-container" id="bioContainer" style="display:none; align-items:center; margin-bottom: 1rem; padding: 1rem; background: rgba(236,72,153,0.1); border-radius: 8px; border: 1px solid rgba(236,72,153,0.3);">
                    <input type="checkbox" id="usarBiometria" name="usarBiometria">
                    <label for="usarBiometria" style="color:#fff; cursor:pointer;">
                        <strong><i class="fas fa-fingerprint text-pink"></i> Configurar FaceID / Huella Dactilar</strong> para iniciar sesión más rápido la próxima vez.
                    </label>
                </div>

                <input type="hidden" id="auth_data" name="auth_data">

                <button type="button" onclick="iniciarBiometria()" class="btn-primary">
                    Registrarme Ahora
                </button>
            </form>

            <script>
                // Solo mostrar la opción de biometría si el navegador lo soporta y parece tener sensor
                document.addEventListener('DOMContentLoaded', async () => {
                    if (window.PublicKeyCredential) {
                        try {
                            const hasBio = await PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable();
                            if (hasBio) {
                                document.getElementById('bioContainer').style.display = 'flex';
                            }
                        } catch (e) {}
                    }
                });
            </script>

            <div class="login-link">
                ¿Ya eres miembro? <a href="login.html" class="text-pink" style="text-decoration: none;">Inicia sesión aquí</a>
            </div>
        </div>
    </main>

    <script src="webauthn.js?v=2.1"></script>

</body>
</html>