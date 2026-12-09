<?php
session_start();
require_once __DIR__ . '/../includes/db.php';

$orden_input = trim($_GET['orden'] ?? $_POST['orden'] ?? '');
$is_from_qr = (isset($_GET['from']) && $_GET['from'] === 'qr') || (isset($_POST['from']) && $_POST['from'] === 'qr');
$pedido = null;
$detalles = [];
$error_msg = '';
$mensaje_mensajero = '';

// Procesar confirmación de entrega por el mensajero
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'confirmar_entrega') {
    $orden_post = trim($_POST['numero_pedido'] ?? '');
    if (!empty($orden_post)) {
        $stmt_up = mysqli_prepare($conexion, "UPDATE pedidos SET estado = 'Entregado' WHERE numero_pedido = ?");
        mysqli_stmt_bind_param($stmt_up, "s", $orden_post);
        if (mysqli_stmt_execute($stmt_up)) {
            $mensaje_mensajero = "¡Entrega registrada y confirmada exitosamente por el mensajero!";
        }
        mysqli_stmt_close($stmt_up);
    }
}

if (!empty($orden_input)) {
    $stmt = mysqli_prepare($conexion, "SELECT * FROM pedidos WHERE numero_pedido = ? OR id = ? LIMIT 1");
    $id_posible = intval($orden_input);
    mysqli_stmt_bind_param($stmt, "si", $orden_input, $id_posible);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $pedido = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);

    if ($pedido) {
        $stmt_det = mysqli_prepare($conexion, "SELECT dp.*, p.nombre, p.imagen FROM detalles_pedido dp LEFT JOIN productos p ON dp.producto_id = p.id WHERE dp.pedido_id = ?");
        mysqli_stmt_bind_param($stmt_det, "i", $pedido['id']);
        mysqli_stmt_execute($stmt_det);
        $res_det = mysqli_stmt_get_result($stmt_det);
        while ($row = mysqli_fetch_assoc($res_det)) {
            $detalles[] = $row;
        }
        mysqli_stmt_close($stmt_det);
    } else {
        $error_msg = "No se encontró ningún pedido con el código: " . htmlspecialchars($orden_input);
    }
}

// Mapeo de estados y pasos
$estados_map = [
    'Recibido'    => 1,
    'Preparando'  => 2,
    'En Camino'   => 3,
    'Entregado'   => 4,
    'Cancelado'   => 0
];

$estado_actual = $pedido['estado'] ?? 'Recibido';
$paso_actual = $estados_map[$estado_actual] ?? 1;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seguimiento de Pedido | El Clóset de Nicky</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&family=Barlow+Condensed:wght@700;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --rosa-nicky: #ff2d78;
            --negro-fondo: #0a0a0a;
            --gris-card: #141416;
            --borde-dark: #27272a;
        }

        body {
            background-color: var(--negro-fondo);
            color: #fff;
            font-family: 'Inter', sans-serif;
            margin: 0;
            padding: 0;
            min-height: 100vh;
        }

        .tracking-container {
            max-width: 920px;
            margin: 40px auto 80px;
            padding: 0 20px;
        }

        .header-card {
            background: linear-gradient(135deg, rgba(255,45,120,0.1), rgba(139,92,246,0.05));
            border: 1px solid var(--borde-dark);
            border-radius: 16px;
            padding: 30px;
            text-align: center;
            margin-bottom: 25px;
        }

        .search-box-wrap {
            max-width: 500px;
            margin: 20px auto 0;
            display: flex;
            gap: 10px;
        }

        .search-input {
            flex: 1;
            padding: 14px 18px;
            background: #18181b;
            border: 1px solid #3f3f46;
            color: #fff;
            border-radius: 8px;
            font-size: 1rem;
            outline: none;
            text-transform: uppercase;
        }
        .search-input:focus { border-color: var(--rosa-nicky); }

        .btn-track {
            background: var(--rosa-nicky);
            color: #fff;
            border: none;
            padding: 0 24px;
            border-radius: 8px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s;
        }
        .btn-track:hover { background: #e0246a; transform: translateY(-2px); }

        /* Banner de Cupón Sorpresa QR */
        .coupon-banner {
            background: linear-gradient(135deg, rgba(255, 45, 120, 0.15), rgba(234, 179, 8, 0.15));
            border: 1px solid #ff2d78;
            border-radius: 14px;
            padding: 20px 25px;
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            animation: pulseGlow 2.5s infinite alternate;
        }
        @keyframes pulseGlow {
            from { box-shadow: 0 0 10px rgba(255,45,120,0.2); }
            to { box-shadow: 0 0 25px rgba(255,45,120,0.4); }
        }

        .coupon-code-badge {
            background: #000;
            border: 2px dashed #ff2d78;
            color: #fff;
            font-family: 'Barlow Condensed', sans-serif;
            font-size: 1.5rem;
            font-weight: 900;
            padding: 6px 18px;
            border-radius: 8px;
            letter-spacing: 2px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        /* Línea de tiempo visual */
        .timeline-card {
            background: var(--gris-card);
            border: 1px solid var(--borde-dark);
            border-radius: 16px;
            padding: 35px 30px;
            margin-bottom: 25px;
        }

        .timeline-wrapper {
            display: flex;
            justify-content: space-between;
            position: relative;
            margin: 40px 0 20px;
        }

        .timeline-bar-bg {
            position: absolute;
            top: 25px;
            left: 5%;
            width: 90%;
            height: 4px;
            background: #27272a;
            z-index: 1;
        }

        .timeline-bar-progress {
            position: absolute;
            top: 25px;
            left: 5%;
            height: 4px;
            background: linear-gradient(90deg, #ff2d78, #10b981);
            z-index: 2;
            transition: width 0.6s ease;
        }

        .timeline-step {
            position: relative;
            z-index: 3;
            text-align: center;
            width: 25%;
        }

        .step-icon-box {
            width: 54px;
            height: 54px;
            border-radius: 50%;
            background: #1f1f23;
            border: 2px solid #3f3f46;
            color: #888;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 12px;
            font-size: 20px;
            transition: all 0.3s;
        }

        .timeline-step.completed .step-icon-box {
            background: #10b981;
            border-color: #10b981;
            color: #fff;
            box-shadow: 0 0 15px rgba(16, 185, 129, 0.4);
        }

        .timeline-step.active .step-icon-box {
            background: var(--rosa-nicky);
            border-color: #fff;
            color: #fff;
            box-shadow: 0 0 20px rgba(255, 45, 120, 0.6);
            animation: pulseActive 2s infinite;
        }

        @keyframes pulseActive {
            0% { transform: scale(1); }
            50% { transform: scale(1.08); }
            100% { transform: scale(1); }
        }

        .step-title {
            font-weight: 700;
            font-size: 0.95rem;
            margin-bottom: 4px;
            color: #888;
        }
        .timeline-step.completed .step-title { color: #fff; }
        .timeline-step.active .step-title { color: var(--rosa-nicky); }

        .step-desc {
            font-size: 0.75rem;
            color: #71717a;
            max-width: 150px;
            margin: 0 auto;
        }

        /* Order Details Card */
        .order-details-grid {
            display: grid;
            grid-template-columns: 1.25fr 0.95fr;
            gap: 25px;
        }

        @media(max-width: 820px) {
            .order-details-grid { grid-template-columns: 1fr; }
            .timeline-wrapper { flex-direction: column; gap: 30px; }
            .timeline-bar-bg, .timeline-bar-progress { display: none; }
            .timeline-step { width: 100%; display: flex; align-items: center; gap: 20px; text-align: left; }
            .step-icon-box { margin: 0; min-width: 50px; }
        }

        .info-card {
            background: var(--gris-card);
            border: 1px solid var(--borde-dark);
            border-radius: 16px;
            padding: 25px;
        }

        .item-row {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 12px 0;
            border-bottom: 1px solid #27272a;
        }
        .item-row:last-child { border-bottom: none; }
        .item-thumb {
            width: 55px;
            height: 55px;
            border-radius: 8px;
            object-fit: cover;
            background: #27272a;
        }

        .badge-status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 700;
            text-transform: uppercase;
        }
        .badge-status.recibido { background: rgba(59, 130, 246, 0.15); color: #60a5fa; border: 1px solid #3b82f6; }
        .badge-status.preparando { background: rgba(234, 179, 8, 0.15); color: #facc15; border: 1px solid #eab308; }
        .badge-status.en-camino { background: rgba(255, 45, 120, 0.15); color: #ff2d78; border: 1px solid #ff2d78; }
        .badge-status.entregado { background: rgba(16, 185, 129, 0.15); color: #34d399; border: 1px solid #10b981; }

        /* Modal Cupón */
        .coupon-modal-backdrop {
            display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.85); backdrop-filter: blur(8px); z-index: 99999;
            align-items: center; justify-content: center; padding: 20px;
        }
        .coupon-modal-backdrop.active { display: flex; }
        .coupon-modal-box {
            background: #141416; border: 2px solid var(--rosa-nicky); border-radius: 20px;
            max-width: 480px; width: 100%; padding: 35px 25px; text-align: center;
            box-shadow: 0 0 50px rgba(255,45,120,0.4); position: relative;
        }

        /* Toast notification */
        #toastCopy {
            position: fixed; bottom: 30px; right: 30px; background: #10b981; color: #fff;
            padding: 12px 20px; border-radius: 8px; font-weight: bold; font-size: 14px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.5); display: none; z-index: 100000;
        }
    </style>
  <link rel="stylesheet" href="chatbot.css">
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar" style="background:#121212; padding:15px 30px; border-bottom:1px solid #27272a; position:sticky; top:0; z-index:100;">
        <div style="display:flex; justify-content:space-between; align-items:center; max-width:1200px; margin:0 auto;">
            <div class="logo">
                <a href="index.html" style="text-decoration:none; color:inherit;">
                    <h1 style="margin:0; font-size:1.4rem;">El Clóset de <span style="color:var(--rosa-nicky);">Nicky</span></h1>
                </a>
            </div>
            <div style="display:flex; gap:20px; align-items:center;">
                <a href="index.html" style="color:#aaa; text-decoration:none; font-size:0.9rem; font-weight:600;"><i class="fas fa-home"></i> Tienda</a>
                <a href="carrito.html" style="color:#aaa; text-decoration:none; font-size:0.9rem; font-weight:600;"><i class="fas fa-shopping-cart"></i> Carrito</a>
                <a href="historial.php" style="color:#aaa; text-decoration:none; font-size:0.9rem; font-weight:600;"><i class="fas fa-box"></i> Mis Compras</a>
            </div>
        </div>
    </nav>

    <div class="tracking-container">

        <!-- Mensaje de confirmación del mensajero -->
        <?php if (!empty($mensaje_mensajero)): ?>
            <div style="background:rgba(16,185,129,0.15); border:1px solid #10b981; color:#34d399; padding:18px; border-radius:12px; text-align:center; margin-bottom:20px; font-weight:bold;">
                <i class="fas fa-check-circle" style="font-size:22px; vertical-align:middle; margin-right:8px;"></i>
                <?php echo htmlspecialchars($mensaje_mensajero); ?>
            </div>
        <?php endif; ?>

        <!-- BANNER DE CUPÓN SORPRESA (Si viene del QR o pedido activo) -->
        <?php if ($pedido): ?>
            <div class="coupon-banner" id="couponBanner">
                <div>
                    <span style="background:var(--rosa-nicky); color:#fff; font-size:11px; font-weight:800; padding:3px 8px; border-radius:4px; text-transform:uppercase;">
                        🎁 Recompensa por Escaneo de Recibo
                    </span>
                    <h3 style="margin:6px 0 2px; font-size:1.25rem;">¡15% OFF en tu Próxima Compra!</h3>
                    <p style="margin:0; font-size:0.85rem; color:#bbb;">Gracias por comprar en El Clóset de Nicky. Usa este cupón en el checkout:</p>
                </div>
                <div style="display:flex; align-items:center; gap:10px;">
                    <div class="coupon-code-badge" onclick="copiarCupon('GRACIAS15')" title="Clic para copiar">
                        GRACIAS15 <i class="far fa-copy" style="font-size:1rem; color:var(--rosa-nicky);"></i>
                    </div>
                    <button type="button" onclick="abrirModalCupon()" style="background:#27272a; border:1px solid #3f3f46; color:#fff; padding:10px 14px; border-radius:8px; font-weight:bold; cursor:pointer; font-size:0.8rem;">
                        Ver Detalle
                    </button>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Header y Búsqueda -->
        <div class="header-card">
            <span style="color:var(--rosa-nicky); font-weight:800; font-size:0.85rem; letter-spacing:1px; text-transform:uppercase;">
                <i class="fas fa-satellite-dish"></i> Radar de Envíos en Tiempo Real
            </span>
            <h1 style="margin:10px 0; font-size:2rem; font-weight:900;">Seguimiento de tu Pedido</h1>
            <p style="color:#aaa; margin:0; font-size:0.95rem;">Ingresa tu código de orden para rastrear el despacho de tus prendas y zapatillas.</p>
            
            <form method="GET" action="seguimiento.php" class="search-box-wrap">
                <input type="text" name="orden" class="search-input" placeholder="Ej. NICKY-6717B..." value="<?php echo htmlspecialchars($orden_input); ?>" required>
                <button type="submit" class="btn-track"><i class="fas fa-search"></i> Rastrear</button>
            </form>

            <?php if (!$pedido && empty($orden_input)): ?>
                <?php
                $res_last = mysqli_query($conexion, "SELECT numero_pedido FROM pedidos ORDER BY id DESC LIMIT 1");
                $last_num = ($r = mysqli_fetch_assoc($res_last)) ? $r['numero_pedido'] : 'NICKY-DEMO';
                ?>
                <div style="margin-top:15px;">
                    <a href="seguimiento.php?orden=<?php echo urlencode($last_num); ?>" style="color:#aaa; font-size:0.8rem; text-decoration:underline;">
                        💡 O haz clic aquí para ver un pedido de prueba (<?php echo htmlspecialchars($last_num); ?>)
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($error_msg)): ?>
            <div style="background:rgba(239,68,68,0.1); border:1px solid #ef4444; color:#f87171; padding:20px; border-radius:12px; text-align:center; margin-bottom:30px;">
                <i class="fas fa-circle-exclamation" style="font-size:24px; margin-bottom:8px; display:block;"></i>
                <strong><?php echo $error_msg; ?></strong>
                <p style="margin:8px 0 0; font-size:0.85rem; color:#aaa;">Verifica que el código coincida con el recibido en tu factura o correo.</p>
            </div>
        <?php endif; ?>

        <?php if ($pedido): ?>
            <!-- Barra de Progreso Visual -->
            <div class="timeline-card">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; border-bottom:1px solid #27272a; padding-bottom:15px;">
                    <div>
                        <span style="color:#888; font-size:0.8rem;">CÓDIGO DE ORDEN</span>
                        <h2 style="margin:2px 0 0; font-family:monospace; font-size:1.4rem; color:#fff;"><?php echo htmlspecialchars($pedido['numero_pedido']); ?></h2>
                    </div>
                    <div>
                        <?php
                        $status_class = strtolower(str_replace(' ', '-', $estado_actual));
                        ?>
                        <span class="badge-status <?php echo $status_class; ?>">
                            <i class="fas fa-circle"></i> Estado: <?php echo htmlspecialchars($estado_actual); ?>
                        </span>
                    </div>
                </div>

                <!-- Línea de Progreso -->
                <?php
                $pct_ancho = '0%';
                if ($paso_actual === 1) $pct_ancho = '15%';
                elseif ($paso_actual === 2) $pct_ancho = '40%';
                elseif ($paso_actual === 3) $pct_ancho = '70%';
                elseif ($paso_actual >= 4) $pct_ancho = '90%';
                ?>
                <div class="timeline-wrapper">
                    <div class="timeline-bar-bg"></div>
                    <div class="timeline-bar-progress" style="width: <?php echo $pct_ancho; ?>;"></div>

                    <!-- Paso 1 -->
                    <div class="timeline-step <?php echo $paso_actual > 1 ? 'completed' : ($paso_actual === 1 ? 'active' : ''); ?>">
                        <div class="step-icon-box"><i class="fas fa-file-invoice"></i></div>
                        <div class="step-title">1. Recibido</div>
                        <div class="step-desc">Pago verificado y orden registrada</div>
                    </div>

                    <!-- Paso 2 -->
                    <div class="timeline-step <?php echo $paso_actual > 2 ? 'completed' : ($paso_actual === 2 ? 'active' : ''); ?>">
                        <div class="step-icon-box"><i class="fas fa-box-open"></i></div>
                        <div class="step-title">2. Preparando</div>
                        <div class="step-desc">Control de calidad y embalaje seguro</div>
                    </div>

                    <!-- Paso 3 -->
                    <div class="timeline-step <?php echo $paso_actual > 3 ? 'completed' : ($paso_actual === 3 ? 'active' : ''); ?>">
                        <div class="step-icon-box"><i class="fas fa-truck-fast"></i></div>
                        <div class="step-title">3. En Camino</div>
                        <div class="step-desc">Despachado con mensajería asignada</div>
                    </div>

                    <!-- Paso 4 -->
                    <div class="timeline-step <?php echo $paso_actual >= 4 ? 'completed active' : ''; ?>">
                        <div class="step-icon-box"><i class="fas fa-house-chimney-check"></i></div>
                        <div class="step-title">4. Entregado</div>
                        <div class="step-desc">Paquete entregado con satisfacción</div>
                    </div>
                </div>

                <div style="background:#18181b; padding:15px 20px; border-radius:10px; margin-top:25px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                    <div style="font-size:0.85rem; color:#aaa;">
                        <i class="far fa-calendar-alt" style="color:var(--rosa-nicky);"></i> <strong>Fecha de Compra:</strong> <?php echo date('d/m/Y h:i A', strtotime($pedido['fecha_pedido'])); ?>
                    </div>
                    <div style="font-size:0.85rem; color:#aaa;">
                        <i class="fas fa-clock" style="color:var(--rosa-nicky);"></i> <strong>Entrega Estimada:</strong> <?php echo date('d/m/Y', strtotime($pedido['fecha_pedido'] . ' + 2 days')); ?>
                    </div>
                </div>
            </div>

            <!-- Detalles del Pedido y Entrega -->
            <div class="order-details-grid">
                <!-- Productos -->
                <div class="info-card">
                    <h3 style="margin-top:0; border-bottom:1px solid #27272a; padding-bottom:12px; font-size:1.1rem;">
                        <i class="fas fa-boxes-stacked" style="color:var(--rosa-nicky);"></i> Productos en el Paquete
                    </h3>
                    
                    <?php if (count($detalles) > 0): ?>
                        <?php foreach ($detalles as $it): ?>
                            <?php
                            $thumb = $it['imagen'] ?? '';
                            if (empty($thumb)) $thumb_src = '../assets/img/zapatillas.png';
                            elseif (strpos($thumb, 'http') === 0) $thumb_src = $thumb;
                            else $thumb_src = '../assets/img/' . $thumb;
                            ?>
                            <div class="item-row">
                                <img src="<?php echo htmlspecialchars($thumb_src); ?>" class="item-thumb" alt="Item" onerror="this.src='https://images.unsplash.com/photo-1608231387042-66d1773070a5?w=100';">
                                <div style="flex:1;">
                                    <div style="font-weight:700; font-size:0.95rem; color:#fff;"><?php echo htmlspecialchars($it['nombre'] ?? 'Producto Streetwear'); ?></div>
                                    <div style="font-size:0.8rem; color:#888;">Talla: <strong style="color:var(--rosa-nicky);"><?php echo htmlspecialchars($it['talla'] ?? 'Única'); ?></strong> • Cantidad: <?php echo intval($it['cantidad']); ?></div>
                                </div>
                                <div style="font-weight:700; color:#fff; font-size:0.95rem;">
                                    $<?php echo number_format($it['precio_unitario'] * $it['cantidad'], 2); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="color:#888; font-size:0.9rem;">Detalles registrados en factura digital.</p>
                    <?php endif; ?>

                    <!-- Desglose de totales -->
                    <div style="margin-top:20px; padding-top:15px; border-top:1px solid #27272a; font-size:0.9rem;">
                        <div style="display:flex; justify-content:space-between; margin-bottom:6px; color:#aaa;">
                            <span>Subtotal</span>
                            <span>$<?php echo number_format($pedido['subtotal'] ?? ($pedido['total'] / 1.07), 2); ?></span>
                        </div>
                        <?php if (!empty($pedido['descuento_cupon']) && floatval($pedido['descuento_cupon']) > 0): ?>
                            <div style="display:flex; justify-content:space-between; margin-bottom:6px; color:#ff2d78;">
                                <span>Descuento (<?php echo htmlspecialchars($pedido['codigo_cupon'] ?? ''); ?>)</span>
                                <span>-$<?php echo number_format($pedido['descuento_cupon'], 2); ?></span>
                            </div>
                        <?php endif; ?>
                        <div style="display:flex; justify-content:space-between; margin-bottom:6px; color:#aaa;">
                            <span>ITBMS (7%)</span>
                            <span>$<?php echo number_format($pedido['impuestos'] ?? 0, 2); ?></span>
                        </div>
                        <div style="display:flex; justify-content:space-between; font-weight:800; font-size:1.15rem; color:#fff; margin-top:10px; padding-top:10px; border-top:1px solid #27272a;">
                            <span>Total Pagado</span>
                            <span style="color:var(--rosa-nicky);">$<?php echo number_format($pedido['total'], 2); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Datos de Entrega y Acciones -->
                <div class="info-card" style="display:flex; flex-direction:column; justify-content:space-between;">
                    <div>
                        <h3 style="margin-top:0; border-bottom:1px solid #27272a; padding-bottom:12px; font-size:1.1rem;">
                            <i class="fas fa-location-dot" style="color:var(--rosa-nicky);"></i> Destino de Entrega
                        </h3>
                        <p style="margin:0 0 5px 0; font-weight:700; color:#fff;"><?php echo htmlspecialchars($pedido['nombre_cliente']); ?></p>
                        <p style="margin:0 0 10px 0; font-size:0.85rem; color:#aaa;">
                            <i class="fas fa-phone"></i> <?php echo htmlspecialchars($pedido['telefono']); ?>
                            <a href="https://wa.me/507<?php echo preg_replace('/\D/', '', $pedido['telefono']); ?>" target="_blank" style="margin-left:8px; color:#25d366; text-decoration:none; font-weight:bold;">
                                <i class="fab fa-whatsapp"></i> Chat
                            </a>
                        </p>
                        
                        <div style="background:#18181b; padding:12px; border-radius:8px; margin-bottom:15px; font-size:0.85rem; color:#ddd; line-height:1.5;">
                            <strong><?php echo htmlspecialchars($pedido['provincia']); ?></strong><br>
                            <?php echo nl2br(htmlspecialchars($pedido['direccion'])); ?>
                        </div>

                        <div style="font-size:0.85rem; color:#aaa; margin-bottom:8px;">
                            <strong>Método de Transporte:</strong><br>
                            <?php echo htmlspecialchars($pedido['metodo_envio']); ?>
                        </div>
                        <div style="font-size:0.85rem; color:#aaa; margin-bottom:15px;">
                            <strong>Método de Pago:</strong> 
                            <span style="text-transform:uppercase; color:#fff; font-weight:bold;"><?php echo htmlspecialchars($pedido['metodo_pago']); ?></span>
                        </div>

                        <!-- ZONA DEL REPARTIDOR / MENSAJERO -->
                        <div style="background: linear-gradient(135deg, rgba(16, 185, 129, 0.12), rgba(59, 130, 246, 0.08)); border: 1px dashed #10b981; border-radius: 12px; padding: 16px; margin-bottom: 20px;">
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                                <span style="color:#10b981; font-weight:800; font-size:0.8rem; text-transform:uppercase;">
                                    <i class="fas fa-motorcycle"></i> Zona del Repartidor
                                </span>
                                <?php if ($estado_actual === 'Entregado'): ?>
                                    <span style="background:#10b981; color:#000; font-weight:800; font-size:10px; padding:2px 8px; border-radius:4px;">
                                        ENTREGA COMPLETADA
                                    </span>
                                <?php else: ?>
                                    <span style="color:#facc15; font-size:11px; font-weight:600;">
                                        Pendiente de entrega
                                    </span>
                                <?php endif; ?>
                            </div>

                            <?php if ($estado_actual === 'Entregado'): ?>
                                <p style="font-size:0.82rem; color:#34d399; margin:0; line-height:1.4;">
                                    <i class="fas fa-circle-check"></i> El repartidor ya confirmó la entrega de este paquete satisfactoriamente.
                                </p>
                            <?php else: ?>
                                <p style="font-size:0.78rem; color:#ccc; margin:0 0 12px 0;">
                                    Si eres el mensajero y estás entregando este paquete al cliente, presiona aquí para validar la entrega:
                                </p>
                                <form method="POST" action="seguimiento.php?orden=<?php echo urlencode($pedido['numero_pedido']); ?>" onsubmit="return confirm('¿Confirmas que estás entregando este paquete a <?php echo addslashes($pedido['nombre_cliente']); ?>?');">
                                    <input type="hidden" name="action" value="confirmar_entrega">
                                    <input type="hidden" name="numero_pedido" value="<?php echo htmlspecialchars($pedido['numero_pedido']); ?>">
                                    <button type="submit" style="width:100%; background:#10b981; color:#000; font-weight:800; font-size:0.85rem; border:none; padding:12px; border-radius:8px; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:8px; transition:0.2s;" onmouseover="this.style.background='#059669'" onmouseout="this.style.background='#10b981'">
                                        <i class="fas fa-check-double"></i> Confirmar Entrega al Cliente
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>

                    </div>

                    <div style="display:flex; flex-direction:column; gap:10px;">
                        <a href="factura.php?orden=<?php echo urlencode($pedido['numero_pedido']); ?>" target="_blank" style="background:#ff2d78; color:#fff; text-decoration:none; padding:12px; border-radius:8px; text-align:center; font-weight:700; font-size:0.9rem; transition:0.2s;">
                            <i class="fas fa-file-invoice"></i> Ver y Descargar Factura
                        </a>
                        <a href="devolucion.php" style="background:#27272a; border:1px solid #3f3f46; color:#ddd; text-decoration:none; padding:12px; border-radius:8px; text-align:center; font-size:0.85rem; font-weight:600; transition:0.2s;">
                            <i class="fas fa-rotate-left"></i> ¿Problema con tu orden? Reportar Queja
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>

    </div>

    <!-- MODAL CUPÓN SORPRESA DE ESCANEO -->
    <div class="coupon-modal-backdrop <?php echo $is_from_qr ? 'active' : ''; ?>" id="couponModal" onclick="if(event.target === this) cerrarModalCupon()">
        <div class="coupon-modal-box">
            <div style="width:65px; height:65px; border-radius:50%; background:linear-gradient(135deg, #ff2d78, #f59e0b); display:flex; align-items:center; justify-content:center; font-size:32px; color:#fff; margin:0 auto 15px; box-shadow:0 0 25px rgba(255,45,120,0.5);">
                🎁
            </div>
            <span style="color:#f59e0b; font-weight:800; font-size:0.8rem; letter-spacing:1px; text-transform:uppercase;">
                ¡Premio por Escaneo de Recibo!
            </span>
            <h2 style="font-size:1.8rem; margin:8px 0; font-weight:900;">15% DE DESCUENTO</h2>
            <p style="color:#ccc; font-size:0.9rem; line-height:1.5; margin-bottom:20px;">
                ¡Felicidades! Al escanear el código QR de tu recibo has desbloqueado un cupón exclusivo para tu próxima compra de zapatillas o streetwear:
            </p>

            <div style="background:#09090b; border:2px dashed #ff2d78; padding:15px; border-radius:12px; margin-bottom:20px;">
                <span style="font-size:0.75rem; color:#888; display:block; margin-bottom:4px;">TU CÓDIGO DE CUPÓN:</span>
                <span style="font-family:'Barlow Condensed', sans-serif; font-size:2.2rem; font-weight:900; color:#ff2d78; letter-spacing:2px;">GRACIAS15</span>
            </div>

            <div style="display:flex; gap:10px; justify-content:center;">
                <button type="button" onclick="copiarCupon('GRACIAS15')" style="background:#ff2d78; color:#fff; border:none; padding:12px 20px; border-radius:8px; font-weight:bold; cursor:pointer; font-size:0.9rem; display:flex; align-items:center; gap:8px;">
                    <i class="far fa-copy"></i> Copiar Cupón
                </button>
                <a href="index.html" style="background:#27272a; border:1px solid #3f3f46; color:#fff; text-decoration:none; padding:12px 20px; border-radius:8px; font-weight:bold; font-size:0.9rem;">
                    Ir a la Tienda
                </a>
            </div>

            <button type="button" onclick="cerrarModalCupon()" style="background:none; border:none; color:#888; font-size:12px; margin-top:15px; cursor:pointer; text-decoration:underline;">
                Cerrar y ver el estado de mi paquete
            </button>
        </div>
    </div>

    <!-- Toast de copiado -->
    <div id="toastCopy">¡Código GRACIAS15 copiado al portapapeles! 🛒</div>

    <script>
        function abrirModalCupon() {
            document.getElementById('couponModal').classList.add('active');
        }

        function cerrarModalCupon() {
            document.getElementById('couponModal').classList.remove('active');
        }

        function copiarCupon(codigo) {
            navigator.clipboard.writeText(codigo).then(() => {
                const toast = document.getElementById('toastCopy');
                toast.style.display = 'block';
                setTimeout(() => { toast.style.display = 'none'; }, 2500);
            }).catch(() => {
                prompt("Copia tu código:", codigo);
            });
        }
    </script>

  <script src="chatbot.js?v=4.1"></script>
</body>
</html>
