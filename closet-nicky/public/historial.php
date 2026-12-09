<?php
session_start();
require_once '../includes/db.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.html");
    exit;
}

$usuario_id = intval($_SESSION['usuario_id']);

// Fetch pedidos
$sql = "SELECT id, numero_pedido, fecha_pedido, total, estado FROM pedidos WHERE usuario_id = $usuario_id ORDER BY fecha_pedido DESC";
$resultado = mysqli_query($conexion, $sql);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Historial de Compras - El Clóset de Nicky</title>
    <link rel="stylesheet" href="styles.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .historial-page {
            min-height: calc(100vh - 64px); 
            background-color: #000;
            padding: 4rem 2rem;
            color: #fff;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
        }
        .historial-card {
            background-color: rgba(24, 24, 27, 0.5);
            border: 1px solid #27272a;
            border-radius: 0.5rem;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }
        .historial-info h3 { margin: 0 0 0.5rem 0; color: #fff; }
        .historial-info p { margin: 0; color: #a1a1aa; font-size: 0.9rem; }
        .text-pink { color: #ec4899; }
        .btn-outline {
            border: 1px solid #ec4899;
            color: #ec4899;
            background: transparent;
            padding: 0.5rem 1rem;
            border-radius: 0.3rem;
            text-decoration: none;
            transition: all 0.3s;
            font-weight: bold;
        }
        .btn-outline:hover {
            background: #ec4899;
            color: #fff;
        }
        .estado-badge {
            background: rgba(236, 72, 153, 0.2);
            color: #ec4899;
            padding: 0.2rem 0.6rem;
            border-radius: 1rem;
            font-size: 0.8rem;
            font-weight: bold;
        }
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
                <div class="nav-links">
                    <a href="index.html">Inicio</a>
                </div>
            </div>
        </div>
    </nav>

    <main class="historial-page" style="margin-top: 64px;">
        <div class="container">
            <div class="section-header" style="margin-bottom: 2rem; text-align: center;">
                <p class="section-label" style="color: #a1a1aa;">Mi Cuenta</p>
                <h2 class="section-title" style="font-size: 2rem; color: #fff;">Historial de <span class="text-pink">Compras</span></h2>
            </div>

            <?php if(mysqli_num_rows($resultado) > 0): ?>
                <?php while($pedido = mysqli_fetch_assoc($resultado)): ?>
                    <div class="historial-card">
                        <div class="historial-info">
                            <h3>Pedido #<?= htmlspecialchars($pedido['numero_pedido']) ?></h3>
                            <p>Fecha: <?= date('d/m/Y H:i', strtotime($pedido['fecha_pedido'])) ?></p>
                            <p>Total: <strong class="text-pink">$<?= number_format($pedido['total'], 2) ?></strong></p>
                        </div>
                        <div>
                            <span class="estado-badge"><i class="fas fa-box"></i> <?= htmlspecialchars($pedido['estado']) ?></span>
                        </div>
                        <div style="display:flex; gap:8px; flex-wrap:wrap;">
                            <a href="seguimiento.php?orden=<?= urlencode($pedido['numero_pedido']) ?>" class="btn-outline" style="border-color:#ff007f; color:#ff007f;"><i class="fas fa-truck-fast"></i> Rastrear</a>
                            <a href="factura.php?orden=<?= urlencode($pedido['numero_pedido']) ?>" class="btn-outline"><i class="fas fa-file-pdf"></i> Factura</a>
                            <a href="devolucion.php?pedido_id=<?= $pedido['id'] ?>" class="btn-outline"><i class="fas fa-undo"></i> Devolver / Queja</a>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="text-align:center; color:#a1a1aa; padding: 3rem; background:rgba(24,24,27,0.5); border-radius:0.5rem;">
                    <i class="fas fa-shopping-bag" style="font-size: 3rem; color:#ec4899; margin-bottom: 1rem;"></i>
                    <p>Aún no has realizado ninguna compra.</p>
                    <a href="index.html" class="btn-outline" style="display:inline-block; margin-top:1rem;">Ir de compras</a>
                </div>
            <?php endif; ?>
        </div>
    </main>
  <script src="chatbot.js?v=4.1"></script>
</body>
</html>
