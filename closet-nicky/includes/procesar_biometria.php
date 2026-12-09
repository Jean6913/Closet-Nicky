<?php
session_start();
// Asegúrate de que db.php esté en la misma carpeta o ajusta la ruta
include __DIR__ . '/db.php'; 

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

// Función para formatear IDs compatibles con WebAuthn
function generateRandomBase64Url($length = 32) {
    return str_replace(['+', '/', '='], ['-', '_', ''], base64_encode(random_bytes($length)));
}

if ($action === 'register_challenge') {
    // Capturamos el email o username del formulario
    $email = mysqli_real_escape_string($conexion, $_GET['email']);
    
    // BUSQUEDA FLEXIBLE: Busca por correo o por nombre de usuario
    $res = mysqli_query($conexion, "SELECT id, nombre, username FROM usuarios WHERE correo = '$email' OR username = '$email' LIMIT 1");
    $user = mysqli_fetch_assoc($res);
    
    if (!$user) {
        echo json_encode(['error' => 'Usuario no encontrado. Regístrate primero en el formulario normal.']);
        exit;
    }

    $challenge = generateRandomBase64Url(32);
    $_SESSION['webauthn_challenge'] = $challenge;
    $_SESSION['webauthn_user_id'] = $user['id'];

    // Detectamos el host real para que el rpId coincida tanto desde PC como desde el celular
    $rp_id = $_SERVER['HTTP_HOST'] ?? '10.109.197.19';
    // Quitamos el puerto si viene incluido (ej: "10.109.197.19:443" → "10.109.197.19")
    $rp_id = explode(':', $rp_id)[0];

    $options = [
        'challenge' => $challenge,
        'rp' => [
            'name' => 'El Clóset de Nicky',
            'id' => $rp_id
        ],
        'user' => [
            // CORRECCIÓN: Usamos el ID real de la base de datos para vincular correctamente
            'id' => base64_encode($user['id']), 
            'name' => $user['username'],
            'displayName' => $user['nombre']
        ],
        'pubKeyCredParams' => [
            ['type' => 'public-key', 'alg' => -7],  // ES256
            ['type' => 'public-key', 'alg' => -257] // RS256
        ],
        'authenticatorSelection' => [
            'authenticatorAttachment' => 'platform', 
            'userVerification' => 'required'
        ],
        'timeout' => 60000,
        'attestation' => 'none'
    ];

    echo json_encode($options);
    exit;
}

if ($action === 'register_verify') {
    $input = json_decode(file_get_contents('php://input'), true);
    $credentialId = $input['data']['id'] ?? '';

    if (empty($credentialId)) {
        echo json_encode(['error' => 'No se recibió el sensor de biometría.']);
        exit;
    }

    $userId = $_SESSION['webauthn_user_id'] ?? 0;
    
    if ($userId > 0) {
        $credIdSafe = mysqli_real_escape_string($conexion, $credentialId);
        // IMPORTANTE: Asegúrate de que esta columna exista en tu tabla 'usuarios'
        $updateSql = "UPDATE usuarios SET webauthn_credential_id = '$credIdSafe' WHERE id = $userId";
        mysqli_query($conexion, $updateSql);
        
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['error' => 'Sesión expirada. Intenta de nuevo.']);
    }
    exit;
}

if ($action === 'login_challenge') {
    $email = mysqli_real_escape_string($conexion, $_GET['email']);
    
    $res = mysqli_query($conexion, "SELECT id, webauthn_credential_id FROM usuarios WHERE correo = '$email' OR username = '$email' LIMIT 1");
    $user = mysqli_fetch_assoc($res);
    
    if (!$user || empty($user['webauthn_credential_id'])) {
        echo json_encode(['error' => 'El usuario no tiene FaceID / Huella registrado.']);
        exit;
    }

    $challenge = generateRandomBase64Url(32);
    $_SESSION['webauthn_challenge'] = $challenge;
    $_SESSION['webauthn_login_user_id'] = $user['id'];

    $options = [
        'challenge' => $challenge,
        'allowCredentials' => [
            [
                'type' => 'public-key',
                'id' => $user['webauthn_credential_id'],
                'transports' => ['internal']
            ]
        ],
        'userVerification' => 'required',
        'timeout' => 60000
    ];

    echo json_encode($options);
    exit;
}

if ($action === 'login_verify') {
    $input = json_decode(file_get_contents('php://input'), true);
    $credentialId = $input['data']['id'] ?? '';
    $userId = $_SESSION['webauthn_login_user_id'] ?? 0;

    $res = mysqli_query($conexion, "SELECT id, nombre, correo, webauthn_credential_id FROM usuarios WHERE id = $userId");
    $user = mysqli_fetch_assoc($res);

    if ($user && $user['webauthn_credential_id'] === $credentialId) {
        // LOGIN EXITOSO
        $_SESSION['usuario_id'] = $user['id'];
        $_SESSION['nombre'] = $user['nombre'];
        if ($user['correo'] === 'admin@elclosetdenicky.com') {
            $_SESSION['is_admin'] = true;
            $_SESSION['admin_logged_in'] = true;
        }
        
        mysqli_query($conexion, "UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = " . $user['id']);
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['error' => 'La autenticación biométrica falló.']);
    }
    exit;
}

echo json_encode(['error' => 'Acción no permitida.']);
?>