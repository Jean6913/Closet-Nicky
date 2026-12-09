<?php
session_start();
require_once '../includes/db.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.html");
    exit;
}

$pedido_id = isset($_GET['pedido_id']) ? intval($_GET['pedido_id']) : 0;
$usuario_id = intval($_SESSION['usuario_id']);

$pedido = null;
$pedidos_usuario = [];

if ($pedido_id > 0) {
    // Verify order belongs to user
    $sql = "SELECT numero_pedido FROM pedidos WHERE id = $pedido_id AND usuario_id = $usuario_id";
    $resultado = mysqli_query($conexion, $sql);
    if(mysqli_num_rows($resultado) > 0) {
        $pedido = mysqli_fetch_assoc($resultado);
    }
} else {
    // Fetch all orders for this user so they can pick one
    $sql_all = "SELECT id, numero_pedido FROM pedidos WHERE usuario_id = $usuario_id ORDER BY fecha_pedido DESC";
    $resultado_all = mysqli_query($conexion, $sql_all);
    while($row = mysqli_fetch_assoc($resultado_all)) {
        $pedidos_usuario[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Devolución / Queja - El Clóset de Nicky</title>
    <link rel="stylesheet" href="styles.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .devolucion-page {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: calc(100vh - 64px); 
            background-color: #000;
            padding: 2rem;
            color: #fff;
        }
        .devolucion-card {
            background-color: rgba(24, 24, 27, 0.5);
            border: 1px solid #27272a;
            border-radius: 0.5rem;
            padding: 2.5rem;
            width: 100%;
            max-width: 500px;
        }
        .input-group { margin-bottom: 1.5rem; }
        .input-field {
            width: 100%;
            background-color: #0f172a; 
            border: 1px solid #27272a;
            padding: 0.8rem 1rem;
            border-radius: 0.5rem;
            color: #fff;
            outline: none;
            font-family: inherit;
        }
        .input-field:focus { border-color: #ec4899; }
        textarea.input-field { resize: vertical; min-height: 100px; }
        .btn-primary {
            background-color: #ec4899;
            color: white;
            border: none;
            padding: 0.8rem;
            border-radius: 0.5rem;
            cursor: pointer;
            font-weight: bold;
            width: 100%;
            font-size: 1rem;
            transition: 0.3s;
        }
        .btn-primary:hover { background-color: #be185d; }
        .text-pink { color: #ec4899; }
    </style>
  <link rel="stylesheet" href="chatbot.css">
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
                    <a href="historial.php" class="icon-btn" title="Volver al historial"><i class="fas fa-arrow-left"></i></a>
                </div>
            </div>
        </div>
    </nav>

    <main class="devolucion-page" style="margin-top: 64px;">
        <div class="devolucion-card">
            <div style="text-align:center; margin-bottom: 2rem;">
                <i class="fas fa-box-open" style="font-size: 3rem; color: #ec4899; margin-bottom: 1rem;"></i>
                <h2>Centro de <span class="text-pink">Devoluciones</span></h2>
                <?php if ($pedido): ?>
                    <p style="color:#a1a1aa; font-size:0.9rem;">Pedido #<?= htmlspecialchars($pedido['numero_pedido']) ?></p>
                <?php else: ?>
                    <p style="color:#a1a1aa; font-size:0.9rem;">Selecciona un pedido para realizar tu queja o devolución</p>
                <?php endif; ?>
            </div>

            <form action="../includes/procesar_devolucion.php" method="POST" enctype="multipart/form-data">
                <?php if ($pedido): ?>
                    <input type="hidden" name="pedido_id" value="<?= $pedido_id ?>">
                <?php else: ?>
                    <div class="input-group">
                        <label style="display: block; margin-bottom: 0.5rem;">Pedido a devolver/reportar</label>
                        <select name="pedido_id" class="input-field" required>
                            <option value="">Selecciona un pedido...</option>
                            <?php foreach ($pedidos_usuario as $p): ?>
                                <option value="<?= $p['id'] ?>">Pedido #<?= htmlspecialchars($p['numero_pedido']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php if (empty($pedidos_usuario)): ?>
                        <p style="color: #ef4444; margin-bottom: 1rem;">No tienes pedidos registrados para realizar devoluciones.</p>
                    <?php endif; ?>
                <?php endif; ?>
                
                <div class="input-group">
                    <label style="display: block; margin-bottom: 0.5rem;">Motivo de la solicitud</label>
                    <select name="motivo" class="input-field" required>
                        <option value="">Selecciona un motivo...</option>
                        <option value="Talla incorrecta">Talla incorrecta</option>
                        <option value="Producto en mal estado o roto">Producto en mal estado o roto</option>
                        <option value="No es lo que esperaba">No es lo que esperaba</option>
                        <option value="Me enviaron algo equivocado">Me enviaron algo equivocado</option>
                    </select>
                </div>

                <div class="input-group">
                    <label style="display: block; margin-bottom: 0.5rem;">Cuéntanos qué pasó (Detalles)</label>
                    <textarea name="descripcion" class="input-field" placeholder="Explica detalladamente por qué deseas devolver el producto..." required></textarea>
                </div>

                <div class="input-group">
                    <label style="display: block; margin-bottom: 0.5rem;">Adjuntar evidencia (Foto del producto)</label>
                    <input type="file" name="foto" class="input-field" accept="image/png, image/jpeg, image/jpg" style="padding: 0.5rem;" required>
                    <small style="color:#a1a1aa; display:block; margin-top:5px;"><i class="fas fa-info-circle"></i> Sube una foto clara del defecto o del producto que recibiste.</small>
                </div>

                <button type="submit" class="btn-primary"><i class="fas fa-paper-plane"></i> Enviar Solicitud</button>
            </form>
        </div>
    </main>
  <script src="chatbot.js?v=4.1"></script>
</body>
</html>
