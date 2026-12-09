// Utilidades para convertir de Base64 a ArrayBuffer y viceversa
function bufferToBase64url(buffer) {
    const bytes = new Uint8Array(buffer);
    let str = '';
    for (const charCode of bytes) {
        str += String.fromCharCode(charCode);
    }
    const base64String = btoa(str);
    return base64String.replace(/\+/g, '-').replace(/\//g, '_').replace(/=/g, '');
}

function base64urlToBuffer(base64url) {
    const padding = '==='.slice((base64url.length + 3) % 4);
    const base64String = base64url.replace(/-/g, '+').replace(/_/g, '/') + padding;
    const str = atob(base64String);
    const buffer = new ArrayBuffer(str.length);
    const bytes = new Uint8Array(buffer);
    for (let i = 0; i < str.length; i++) {
        bytes[i] = str.charCodeAt(i);
    }
    return buffer;
}

// 1. Registrar FaceID (desde login.html)
async function registrarFaceID() {
    const email = document.getElementById('email_input').value;
    if (!email) {
        alert("Por favor, ingresa tu correo primero para asociar el FaceID.");
        return;
    }

    try {
        const res = await fetch(`../includes/procesar_biometria.php?action=register_challenge&email=${encodeURIComponent(email)}`);
        const options = await res.json();

        if (options.error) {
            alert("Error: " + options.error);
            return;
        }

        options.challenge = base64urlToBuffer(options.challenge);
        options.user.id = base64urlToBuffer(options.user.id);

        const credential = await navigator.credentials.create({ publicKey: options });

        const attestationResponse = {
            id: credential.id,
            rawId: bufferToBase64url(credential.rawId),
            type: credential.type,
            response: {
                clientDataJSON: bufferToBase64url(credential.response.clientDataJSON),
                attestationObject: bufferToBase64url(credential.response.attestationObject)
            }
        };

        const verifyRes = await fetch('../includes/procesar_biometria.php?action=register_verify', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email: email, data: attestationResponse })
        });

        const result = await verifyRes.json();
        if (result.success) {
            alert("¡FaceID / Huella registrado exitosamente! Ahora puedes iniciar sesion con biometria.");
        } else {
            alert("Error al registrar: " + result.error);
        }

    } catch (e) {
        console.error(e);
        alert("El registro biometrico fallo o fue cancelado. " + e.message);
    }
}

// 2. Login con FaceID (desde login.html)
async function loginFaceID() {
    const email = document.getElementById('email_input').value;
    if (!email) {
        alert("Por favor, ingresa tu correo para iniciar sesion.");
        return;
    }

    try {
        const res = await fetch(`../includes/procesar_biometria.php?action=login_challenge&email=${encodeURIComponent(email)}`);
        const options = await res.json();

        if (options.error) {
            alert("Error: " + options.error);
            return;
        }

        options.challenge = base64urlToBuffer(options.challenge);
        if (options.allowCredentials) {
            for (let cred of options.allowCredentials) {
                cred.id = base64urlToBuffer(cred.id);
            }
        }

        const assertion = await navigator.credentials.get({ publicKey: options });

        const assertionResponse = {
            id: assertion.id,
            rawId: bufferToBase64url(assertion.rawId),
            type: assertion.type,
            response: {
                authenticatorData: bufferToBase64url(assertion.response.authenticatorData),
                clientDataJSON: bufferToBase64url(assertion.response.clientDataJSON),
                signature: bufferToBase64url(assertion.response.signature)
            }
        };

        const verifyRes = await fetch('../includes/procesar_biometria.php?action=login_verify', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email: email, data: assertionResponse })
        });

        const result = await verifyRes.json();
        if (result.success) {
            window.location.href = 'index.html';
        } else {
            alert("Error de autenticacion biometrica: " + result.error);
        }

    } catch (e) {
        console.error(e);
        alert("El inicio de sesion biometrico fallo. " + e.message);
    }
}

// ─────────────────────────────────────────────────────────────────────────────
// 3. iniciarBiometria() — Se llama desde el boton de registro.php
//    Valida el formulario, verifica soporte biometrico, activa el sensor
//    del dispositivo y envia el formulario con el auth_data incluido.
// ─────────────────────────────────────────────────────────────────────────────
async function iniciarBiometria() {

    // Paso 1: Validar que el formulario este completo
    const form = document.getElementById('formRegistro');
    if (!form.checkValidity()) {
        form.reportValidity();
        return;
    }

    // Funcion auxiliar para enviar el formulario normalmente (sin biometria)
    const submitNormal = () => {
        const btn = document.querySelector('button[onclick="iniciarBiometria()"]');
        if (btn) btn.innerHTML = 'Procesando...';
        form.submit();
    };

    // Paso 2: Verificar si el usuario optó por la biometría
    const checkbox = document.getElementById('usarBiometria');
    if (!checkbox || !checkbox.checked) {
        return submitNormal(); // Registro normal sin intentar biometría
    }

    // Paso 3: Verificar soporte de WebAuthn en el navegador
    if (!window.PublicKeyCredential) {
        console.warn('El navegador no soporta WebAuthn. Procediendo con registro estandar.');
        return submitNormal();
    }

    // Paso 4: Verificar si hay sensor biometrico disponible en el dispositivo
    let tieneAutenticador = false;
    try {
        tieneAutenticador = await PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable();
    } catch (e) {
        tieneAutenticador = false;
    }

    if (!tieneAutenticador) {
        console.warn('No se detecto sensor biometrico. Procediendo con registro estandar.');
        return submitNormal();
    }

    // Paso 4: Cambiar boton a estado "cargando"
    const btn = document.querySelector('button[onclick="iniciarBiometria()"]');
    const textoOriginal = btn ? btn.innerHTML : 'Registrarme Ahora';
    if (btn) {
        btn.innerHTML = '&#9203; Activando biometria...';
        btn.disabled = true;
    }

    try {
        const rpId = window.location.hostname;

        const publicKeyOptions = {
            challenge: crypto.getRandomValues(new Uint8Array(32)),
            rp: {
                name: "El Closet de Nicky",
                id: rpId
            },
            user: {
                id: crypto.getRandomValues(new Uint8Array(16)),
                name: document.querySelector('input[name="email"]').value || "usuario",
                displayName: document.querySelector('input[name="nombre"]').value || "Usuario"
            },
            pubKeyCredParams: [
                { alg: -7,   type: "public-key" },
                { alg: -257, type: "public-key" }
            ],
            authenticatorSelection: {
                authenticatorAttachment: "platform",
                userVerification: "required"
            },
            timeout: 60000
        };

        const credential = await navigator.credentials.create({ publicKey: publicKeyOptions });

        const base64Id = btoa(String.fromCharCode(...new Uint8Array(credential.rawId)));
        document.getElementById('auth_data').value = base64Id;

        // Enviar con biometria
        form.submit();

    } catch (error) {
        console.warn('Autenticacion biometrica cancelada o fallida:', error);
        
        // Si el usuario cancela o hay un error de seguridad/http, procedemos con el registro estandar (contraseña)
        // en vez de bloquearlo completamente.
        submitNormal();
    }
}
