<?php
session_start();
require_once __DIR__ . '/../includes/db.php';

$id_producto = isset($_GET['id']) ? intval($_GET['id']) : 1;

// Procesar nueva reseña
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['estrellas'], $_POST['comentario'])) {
    if (isset($_SESSION['usuario_id'])) {
        $user_id = intval($_SESSION['usuario_id']);
        $estrellas = intval($_POST['estrellas']);
        $comentario = trim($_POST['comentario']);
        
        if ($estrellas >= 1 && $estrellas <= 5 && !empty($comentario)) {
            $stmt_rev = mysqli_prepare($conexion, "INSERT INTO resenas (producto_id, usuario_id, calificacion, comentario) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt_rev, "iiis", $id_producto, $user_id, $estrellas, $comentario);
            mysqli_stmt_execute($stmt_rev);
            mysqli_stmt_close($stmt_rev);
            header("Location: producto.php?id=" . $id_producto . "&review=success");
            exit;
        }
    }
}

// Consultar producto de forma segura
$stmt = mysqli_prepare($conexion, "SELECT p.*, c.nombre AS nombre_categoria FROM productos p INNER JOIN categorias c ON p.categoria_id = c.id WHERE p.id = ?");
mysqli_stmt_bind_param($stmt, "i", $id_producto);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$producto = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$producto) {
    echo "<!DOCTYPE html><html lang='es'><head><meta charset='UTF-8'><title>Producto no encontrado</title><link rel='stylesheet' href='styles.css'>  <link rel="stylesheet" href="chatbot.css">
</head><body style='background:#000;color:#fff;text-align:center;padding:100px 20px;'><h1 style='color:#ff2d78;'>Producto no encontrado</h1><p style='margin-top:20px;'><a href='index.html' style='color:#fff;text-decoration:underline;'>← Volver a la tienda</a></p>  <script src="chatbot.js?v=4.1"></script>
</body></html>";
    exit;
}

// Stock y almacén directamente de la base de datos (carga instantánea sin latencia)
$stock_en_vivo = intval($producto['stock'] ?? 0);
$ubicacion_almacen = "Almacén Central (Panamá)";

// Resolver imagen
$prod_img = $producto['imagen'] ?? '';
if (!empty($prod_img) && (strpos($prod_img, 'http://') === 0 || strpos($prod_img, 'https://') === 0)) {
    $img_url = $prod_img;
} else {
    $img_url = '../assets/img/' . (!empty($prod_img) ? $prod_img : 'zapatillas.png');
}

// Calcular precio y oferta
$precio_base = floatval($producto['precio']);
$precio_final = $precio_base;
$tiene_oferta = false;
if (!empty($producto['es_oferta']) && !empty($producto['precio_oferta']) && floatval($producto['precio_oferta']) > 0) {
    $precio_final = floatval($producto['precio_oferta']);
    $tiene_oferta = true;
}

// Parsear tallas
$tallas_raw = $producto['tallas_disponibles'] ?? $producto['talla'] ?? 'Única';
$tallas_arr = [];
if (!empty($tallas_raw)) {
    $json_t = json_decode($tallas_raw, true);
    if (is_array($json_t)) {
        $tallas_arr = $json_t;
    } else {
        $tallas_arr = array_filter(array_map('trim', explode(',', $tallas_raw)));
    }
}
if (empty($tallas_arr)) {
    $tallas_arr = ['S', 'M', 'L', 'XL'];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($producto['nombre']); ?> | El Clóset de Nicky</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&family=Barlow+Condensed:wght@700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
    <style>
        :root {
            --rosa-nicky: #ff2d78;
            --negro-fondo: #0a0a0a;
            --blanco: #ffffff;
            --gris-suave: #222;
        }

        body { font-family: 'Inter', sans-serif; margin: 0; background-color: var(--negro-fondo); color: var(--blanco); }

        .container { max-width: 1200px; margin: 0 auto; padding: 40px 20px; }
        .main-layout { display: grid; grid-template-columns: 1.1fr 0.9fr; gap: 50px; }

        @media (max-width: 850px) {
            .main-layout { grid-template-columns: 1fr; }
        }

        .imagen-box { 
            background-color: #121212; border-radius: 16px; display: flex; 
            justify-content: center; align-items: center; min-height: 480px; border: 1px solid #222;
            overflow: hidden; position: relative;
        }
        .imagen-box img { max-width: 90%; max-height: 450px; object-fit: contain; transition: transform 0.4s ease; }
        .imagen-box:hover img { transform: scale(1.05); }

        .categoria-badge { color: var(--rosa-nicky); text-transform: uppercase; font-size: 13px; font-weight: 700; letter-spacing: 2px; }
        .producto-titulo { font-size: 36px; margin: 10px 0 15px 0; font-weight: 800; line-height: 1.2; }
        .precios-wrap { display: flex; align-items: center; gap: 15px; margin-bottom: 25px; }
        .precio-actual { font-size: 32px; font-weight: 800; color: var(--rosa-nicky); }
        .precio-tachado { font-size: 20px; color: #777; text-decoration: line-through; }
        .badge-descuento { background: #ff2d78; color: #fff; font-size: 12px; font-weight: 700; padding: 4px 10px; border-radius: 4px; text-transform: uppercase; }

        .stock-info { margin-bottom: 25px; padding: 15px; background: #141414; border-radius: 10px; border: 1px solid #27272a; }

        .selector-label { font-weight: 600; margin-bottom: 12px; display: block; color: #ccc; font-size: 14px; }
        .talla-grid { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 30px; }
        .talla-btn { border: 1px solid #333; padding: 12px 20px; text-align: center; border-radius: 8px; cursor: pointer; color: #fff; background: #141414; font-weight: 600; transition: all 0.2s; }
        .talla-btn:hover, .talla-btn.active { border-color: var(--rosa-nicky); background: rgba(255, 45, 120, 0.15); color: #fff; }

        .btn-add-cart { background: linear-gradient(135deg, #ff2d78, #ff6a9a); color: white; width: 100%; padding: 18px; border: none; border-radius: 50px; font-size: 16px; font-weight: 700; cursor: pointer; margin-bottom: 15px; transition: transform 0.2s, box-shadow 0.2s; display: flex; align-items: center; justify-content: center; gap: 10px; }
        .btn-add-cart:hover { transform: scale(1.02); box-shadow: 0 0 30px rgba(255, 45, 120, 0.4); }
        .btn-view-cart { background: transparent; border: 1px solid #444; color: #fff; width: 100%; padding: 16px; border-radius: 50px; cursor: pointer; text-align: center; text-decoration: none; display: block; font-weight: 600; transition: 0.2s; }
        .btn-view-cart:hover { border-color: var(--rosa-nicky); color: var(--rosa-nicky); }

        /* Guía de Tallas Modal */
        .btn-guia-tallas {
            background: rgba(255, 45, 120, 0.1); border: 1px solid rgba(255, 45, 120, 0.3); color: var(--rosa-nicky); cursor: pointer;
            font-size: 13px; font-weight: 600; display: inline-flex; align-items: center; gap: 6px;
            transition: all 0.2s; padding: 5px 12px; border-radius: 20px;
        }
        .btn-guia-tallas:hover { background: var(--rosa-nicky); color: #fff; border-color: var(--rosa-nicky); }
        .size-modal-backdrop {
            display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0, 0, 0, 0.8); backdrop-filter: blur(8px); z-index: 9999;
            align-items: center; justify-content: center; padding: 20px;
        }
        .size-modal-backdrop.active { display: flex; animation: fadeInModal 0.25s ease; }
        .size-modal-card {
            background: #141416; border: 1px solid #27272a; border-radius: 16px; width: 100%;
            max-width: 660px; max-height: 90vh; overflow-y: auto; padding: 25px; position: relative;
            box-shadow: 0 20px 50px rgba(0,0,0,0.8);
        }
        @keyframes fadeInModal { from { opacity: 0; transform: scale(0.95); } to { opacity: 1; transform: scale(1); } }
        .modal-tabs { display: flex; gap: 10px; border-bottom: 1px solid #27272a; margin: 15px 0 20px; overflow-x: auto; }
        .modal-tab-btn {
            background: none; border: none; color: #888; font-weight: 700; font-size: 13px;
            padding: 10px 14px; cursor: pointer; border-bottom: 2px solid transparent; transition: all 0.2s;
            white-space: nowrap;
        }
        .modal-tab-btn.active { color: var(--rosa-nicky); border-bottom-color: var(--rosa-nicky); }
        .size-table {
            width: 100%; border-collapse: collapse; font-size: 13px; text-align: center; margin-bottom: 15px;
        }
        .size-table th { background: #1c1c1f; color: #ccc; padding: 12px 10px; font-weight: 700; text-transform: uppercase; font-size: 11px; letter-spacing: 1px; }
        .size-table td { padding: 12px 10px; border-bottom: 1px solid #27272a; color: #eee; }
        .size-table tr:hover td { background: rgba(255, 45, 120, 0.08); cursor: pointer; }
        .size-table tr.highlight td { background: rgba(255, 45, 120, 0.2); color: #fff; font-weight: bold; }
        .tip-box {
            background: rgba(255, 45, 120, 0.08); border-left: 3px solid var(--rosa-nicky);
            padding: 12px 15px; border-radius: 6px; font-size: 13px; color: #ddd; margin-top: 15px; line-height: 1.5;
        }

        /* Toast de confirmación */
        #toastCart {
            position: fixed; bottom: 30px; right: 30px; background: #18181b; border: 1px solid var(--rosa-nicky);
            padding: 16px 24px; border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.5); display: none;
            align-items: center; gap: 15px; z-index: 1000; animation: slideUp 0.3s ease;
        }
        @keyframes slideUp { from { transform: translateY(50px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }

        /* Reviews */
        .reviews-section { margin-top: 60px; padding-top: 40px; border-top: 1px solid #222; }
        .reviews-title { font-size: 26px; margin-bottom: 25px; }
        .review-card { background: #141414; border: 1px solid #27272a; border-radius: 12px; padding: 20px; margin-bottom: 15px; }
        .review-header { display: flex; justify-content: space-between; margin-bottom: 10px; align-items: center; }
        .review-author { font-weight: 600; color: #fff; display: flex; align-items: center; gap: 10px; }
        .review-avatar { width: 32px; height: 32px; background: var(--rosa-nicky); color: #fff; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 13px; }
        .review-date { font-size: 13px; color: #888; }
        .review-stars { color: var(--rosa-nicky); font-size: 14px; margin-bottom: 8px; }
        .review-text { color: #ccc; font-size: 14px; line-height: 1.6; }
        
        .review-form { background: #141414; padding: 25px; border-radius: 12px; border: 1px solid #27272a; margin-top: 30px; }
        .review-form label { display: block; margin-bottom: 8px; color: #ccc; font-size: 14px; }
        .review-form select, .review-form textarea { width: 100%; background: #0a0a0a; border: 1px solid #333; color: #fff; padding: 12px; border-radius: 8px; margin-bottom: 15px; box-sizing: border-box; font-family: inherit; }
    </style>
  <link rel="stylesheet" href="chatbot.css">
</head>
<body>

    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">
                <a href="index.html" style="text-decoration:none; color:inherit;">
                    <h1>El Clóset de <span style="color:var(--rosa-nicky);">Nicky</span></h1>
                </a>
            </div>
            
            <div class="nav-links">
                <a href="index.html" class="nav-link">Home</a>
                <a href="hombres.html" class="nav-link">Hombre</a>
                <a href="mujer.html" class="nav-link">Mujer</a>
                <a href="zapatillas.html" class="nav-link">Zapatillas</a>
                <a href="accesorios.html" class="nav-link">Accesorios</a>
                <a href="ofertas.html" class="nav-link">Ofertas</a>
            </div>

            <div class="nav-icons" style="display:flex; align-items:center; gap:15px;">
                <a href="index.html" class="icon-btn" title="Buscar productos">🔍</a>
                <a href="login.html" class="icon-btn" title="Mi Cuenta">👤</a>
                <a href="carrito.html" class="icon-btn cart-btn" title="Ver Carrito" style="position:relative; text-decoration:none;">
                    🛒<span class="cart-badge" id="cartBadgeHeader" style="position:absolute; top:-6px; right:-6px; background:var(--rosa-nicky); color:#fff; font-size:11px; font-weight:bold; border-radius:50%; width:18px; height:18px; display:flex; align-items:center; justify-content:center;">0</span>
                </a>
            </div>
        </div>
    </nav>

    <div class="container" style="margin-top: 80px;">
        <div class="main-layout">
            <div class="imagen-box">
                <img src="<?php echo htmlspecialchars($img_url); ?>" alt="<?php echo htmlspecialchars($producto['nombre']); ?>" onerror="this.src='https://images.unsplash.com/photo-1608231387042-66d1773070a5?w=500';">
            </div>

            <div class="info">
                <span class="categoria-badge"><?php echo htmlspecialchars($producto['marca'] ?? 'Nicky'); ?> • <?php echo htmlspecialchars($producto['nombre_categoria']); ?></span>
                <h1 class="producto-titulo"><?php echo htmlspecialchars($producto['nombre']); ?></h1>
                
                <div class="precios-wrap">
                    <span class="precio-actual">$<?php echo number_format($precio_final, 2); ?></span>
                    <?php if ($tiene_oferta): ?>
                        <span class="precio-tachado">$<?php echo number_format($precio_base, 2); ?></span>
                        <span class="badge-descuento">OFERTA</span>
                    <?php endif; ?>
                </div>

                <div class="stock-info">
                    <div style="margin-bottom: 8px;">
                        <i class="fa-solid fa-box" style="color: var(--rosa-nicky); width: 20px;"></i> 
                        <span style="color: #ccc;">Disponibilidad:</span> 
                        <span style="color: <?php echo $stock_en_vivo > 0 ? '#4caf50' : '#f44336'; ?>; font-weight: 700;">
                            <?php echo $stock_en_vivo > 0 ? "$stock_en_vivo unidades en stock" : "Agotado temporalmente"; ?>
                        </span>
                    </div>
                    <div>
                        <i class="fa-solid fa-truck-fast" style="color: var(--rosa-nicky); width: 20px;"></i> 
                        <span style="color: #ccc;">Envío:</span> 
                        <span style="color: #fff; font-weight: 600;">Despacho rápido a todo Panamá</span>
                    </div>
                </div>

                <p style="color: #a1a1aa; line-height: 1.6; margin-bottom: 25px;">
                    <?php echo htmlspecialchars($producto['descripcion'] ?? 'Prenda de alta calidad con diseño streetwear auténtico.'); ?>
                </p>

                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                    <span class="selector-label" style="margin-bottom:0;">Selecciona tu talla:</span>
                    <button type="button" class="btn-guia-tallas" onclick="openSizeModal()">
                        <i class="fa-solid fa-ruler-combined"></i> Guía Interactiva de Tallas
                    </button>
                </div>
                <div class="talla-grid" id="tallaSelector">
                    <?php foreach ($tallas_arr as $index => $t): ?>
                        <button type="button" class="talla-btn <?php echo $index === 0 ? 'active' : ''; ?>" data-size="<?php echo htmlspecialchars($t); ?>" onclick="selectSize(this)">
                            <?php echo htmlspecialchars($t); ?>
                        </button>
                    <?php endforeach; ?>
                </div>

                <button class="btn-add-cart" id="btnAddToCart" onclick="agregarAlCarrito()">
                    <i class="fa-solid fa-cart-plus"></i> Añadir al Carrito
                </button>
                <a href="carrito.html" class="btn-view-cart">
                    Ir al Carrito de Compras →
                </a>
            </div>
        </div>
        
        <!-- SECCIÓN DE RESEÑAS -->
        <div class="reviews-section">
            <h2 class="reviews-title">Opiniones y Reseñas de Clientes</h2>
            
            <?php
            $stmt_r = mysqli_prepare($conexion, "SELECT r.*, u.nombre FROM resenas r INNER JOIN usuarios u ON r.usuario_id = u.id WHERE r.producto_id = ? ORDER BY r.fecha DESC");
            mysqli_stmt_bind_param($stmt_r, "i", $id_producto);
            mysqli_stmt_execute($stmt_r);
            $res_reviews = mysqli_stmt_get_result($stmt_r);
            
            if (mysqli_num_rows($res_reviews) > 0) {
                while($review = mysqli_fetch_assoc($res_reviews)) {
                    $estrellas = intval($review['calificacion'] ?? 5);
                    $estrellas_html = str_repeat('★', $estrellas) . str_repeat('☆', 5 - $estrellas);
                    $inicial = strtoupper(substr($review['nombre'], 0, 1));
                    $fecha = date('d/m/Y', strtotime($review['fecha']));
                    
                    echo "
                    <div class='review-card'>
                        <div class='review-header'>
                            <div class='review-author'>
                                <div class='review-avatar'>$inicial</div>
                                " . htmlspecialchars($review['nombre']) . "
                            </div>
                            <div class='review-date'>$fecha</div>
                        </div>
                        <div class='review-stars'>$estrellas_html</div>
                        <div class='review-text'>" . htmlspecialchars($review['comentario']) . "</div>
                    </div>";
                }
            } else {
                echo "<p style='color: #888; font-style: italic;'>Aún no hay reseñas para este producto. ¡Sé el primero en compartir tu experiencia!</p>";
            }
            mysqli_stmt_close($stmt_r);
            ?>
            
            <?php if (isset($_SESSION['usuario_id'])): ?>
                <?php if (isset($_GET['review']) && $_GET['review'] === 'success'): ?>
                    <div style="background: rgba(76, 175, 80, 0.15); border: 1px solid #4caf50; color: #4caf50; padding: 15px; border-radius: 8px; margin-top: 25px;">
                        ✓ ¡Muchas gracias! Tu reseña ha sido publicada exitosamente.
                    </div>
                <?php endif; ?>
                
                <div class="review-form">
                    <h3 style="margin-top:0; margin-bottom:15px;">Deja tu valoración</h3>
                    <form method="POST">
                        <label>Puntuación</label>
                        <select name="estrellas" required>
                            <option value="5">★★★★★ - Excelente</option>
                            <option value="4">★★★★☆ - Muy Bueno</option>
                            <option value="3">★★★☆☆ - Bueno</option>
                            <option value="2">★★☆☆☆ - Regular</option>
                            <option value="1">★☆☆☆☆ - Malo</option>
                        </select>
                        
                        <label>Tu comentario</label>
                        <textarea name="comentario" rows="3" placeholder="¿Qué te pareció el ajuste, la calidad y el estilo?" required></textarea>
                        
                        <button type="submit" class="btn-add-cart" style="width: auto; padding: 12px 30px; font-size: 14px;">
                            Publicar Reseña
                        </button>
                    </form>
                </div>
            <?php else: ?>
                <div style="background: rgba(255, 45, 120, 0.08); border: 1px solid var(--rosa-nicky); padding: 20px; border-radius: 10px; margin-top: 30px; text-align: center;">
                    <p style="margin: 0 0 10px 0;">¿Compraste este producto? Inicia sesión para dejar tu valoración.</p>
                    <a href="login.html" style="color: var(--rosa-nicky); font-weight: bold; text-decoration: none;">Iniciar Sesión Aquí →</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Notificación emergente toast -->
    <div id="toastCart">
        <span style="font-size:20px;">🛍️</span>
        <div>
            <strong style="color:#fff; display:block;">¡Producto agregado!</strong>
            <span style="color:#a1a1aa; font-size:13px;" id="toastItemName">Se añadió al carrito</span>
        </div>
        <a href="carrito.html" style="margin-left:15px; background:var(--rosa-nicky); color:#fff; text-decoration:none; padding:6px 12px; border-radius:6px; font-size:12px; font-weight:bold;">Ver Carrito</a>
    </div>

    <script>
        let selectedSize = '<?php echo htmlspecialchars($tallas_arr[0] ?? "Única"); ?>';

        function selectSize(btn) {
            document.querySelectorAll('.talla-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            selectedSize = btn.dataset.size;
        }

        function updateCartBadge() {
            try {
                const cart = JSON.parse(localStorage.getItem('nicky_cart')) || [];
                const totalQty = cart.reduce((acc, i) => acc + (parseInt(i.qty) || 1), 0);
                const badge = document.getElementById('cartBadgeHeader');
                if (badge) {
                    badge.textContent = totalQty;
                    badge.style.display = totalQty > 0 ? 'flex' : 'none';
                }
            } catch (e) {}
        }

        function agregarAlCarrito() {
            const product = {
                id: <?php echo intval($producto['id']); ?>,
                name: <?php echo json_encode($producto['nombre']); ?>,
                price: <?php echo floatval($precio_final); ?>,
                originalPrice: <?php echo floatval($precio_base); ?>,
                image: <?php echo json_encode($img_url); ?>,
                selectedSize: selectedSize,
                qty: 1
            };

            let cart = [];
            try {
                cart = JSON.parse(localStorage.getItem('nicky_cart')) || [];
            } catch (e) {
                cart = [];
            }

            const existingIndex = cart.findIndex(item => item.id === product.id && item.selectedSize === product.selectedSize);
            if (existingIndex > -1) {
                cart[existingIndex].qty = (parseInt(cart[existingIndex].qty) || 1) + 1;
            } else {
                cart.push(product);
            }

            localStorage.setItem('nicky_cart', JSON.stringify(cart));
            updateCartBadge();

            // Mostrar toast
            const toast = document.getElementById('toastCart');
            document.getElementById('toastItemName').textContent = `${product.name} (Talla: ${selectedSize})`;
            toast.style.display = 'flex';
            setTimeout(() => { toast.style.display = 'none'; }, 4000);
        }

        document.addEventListener('DOMContentLoaded', () => {
            updateCartBadge();
        });

        // Funciones del Modal de Guía de Tallas
        function openSizeModal() {
            document.getElementById('sizeChartModal').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeSizeModal() {
            document.getElementById('sizeChartModal').classList.remove('active');
            document.body.style.overflow = '';
        }

        function switchSizeTab(tabKey) {
            document.querySelectorAll('.modal-tab-btn').forEach(b => b.classList.remove('active'));
            document.querySelectorAll('.size-tab-pane').forEach(p => p.style.display = 'none');
            
            const targetPane = document.getElementById('sizeTab-' + tabKey);
            if (targetPane) targetPane.style.display = 'block';

            if (event && event.currentTarget) {
                event.currentTarget.classList.add('active');
            }
        }

        function pickSizeFromChart(sizeLabel) {
            // Buscar si la talla existe entre los botones del producto
            let matchedBtn = null;
            const buttons = document.querySelectorAll('.talla-btn');
            buttons.forEach(btn => {
                const btnSize = btn.dataset.size ? btn.dataset.size.trim().toLowerCase() : '';
                const target = sizeLabel.trim().toLowerCase();
                if (btnSize === target || btnSize === target.replace(' us', '') || target.includes(btnSize)) {
                    matchedBtn = btn;
                }
            });

            if (matchedBtn) {
                selectSize(matchedBtn);
            } else {
                // Si no coincide exactamente, asignamos la talla seleccionada
                selectedSize = sizeLabel;
                // Feedback visual
                buttons.forEach(b => b.classList.remove('active'));
            }

            closeSizeModal();

            // Mensaje de retroalimentación
            const toast = document.getElementById('toastCart');
            if (toast) {
                document.getElementById('toastItemName').textContent = `Talla ${sizeLabel} seleccionada`;
                toast.style.display = 'flex';
                setTimeout(() => { toast.style.display = 'none'; }, 2500);
            }
        }

        // Cerrar con Escape
        window.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeSizeModal();
        });
    </script>

    <!-- MODAL GUÍA DE TALLAS INTERACTIVA -->
    <div class="size-modal-backdrop" id="sizeChartModal" onclick="if(event.target === this) closeSizeModal()">
        <div class="size-modal-card">
            <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #27272a; padding-bottom:15px;">
                <div style="display:flex; align-items:center; gap:12px;">
                    <div style="width:40px; height:40px; border-radius:10px; background:rgba(255,45,120,0.15); color:var(--rosa-nicky); display:flex; align-items:center; justify-content:center; font-size:18px;">
                        <i class="fa-solid fa-ruler-combined"></i>
                    </div>
                    <div>
                        <h3 style="margin:0; font-size:18px; font-weight:800; letter-spacing:0.5px;">Guía Interactiva de Tallas</h3>
                        <p style="margin:2px 0 0 0; font-size:12px; color:#888;">El Clóset de Nicky • Streetwear & Sneakers</p>
                    </div>
                </div>
                <button type="button" onclick="closeSizeModal()" style="background:none; border:none; color:#aaa; font-size:26px; cursor:pointer; line-height:1; transition:0.2s;" onmouseover="this.style.color='#fff'" onmouseout="this.style.color='#aaa'">&times;</button>
            </div>

            <!-- Tabs -->
            <div class="modal-tabs">
                <button type="button" class="modal-tab-btn active" onclick="switchSizeTab('sneakers')"><i class="fa-solid fa-shoe-prints"></i> Calzado / Sneakers</button>
                <button type="button" class="modal-tab-btn" onclick="switchSizeTab('tops')"><i class="fa-solid fa-shirt"></i> Hoodies & Camisetas</button>
                <button type="button" class="modal-tab-btn" onclick="switchSizeTab('bottoms')"><i class="fa-solid fa-person"></i> Pantalones & Joggers</button>
                <button type="button" class="modal-tab-btn" onclick="switchSizeTab('tips')"><i class="fa-solid fa-circle-question"></i> ¿Cómo Medirme?</button>
            </div>

            <!-- Tab 1: Sneakers -->
            <div id="sizeTab-sneakers" class="size-tab-pane">
                <p style="font-size:12px; color:#aaa; margin-bottom:12px;">Haz clic en tu talla para seleccionarla automáticamente en este producto:</p>
                <table class="size-table">
                    <thead>
                        <tr>
                            <th>US Men</th>
                            <th>US Women</th>
                            <th>EU / EUR</th>
                            <th>CM (Largo)</th>
                            <th>UK</th>
                            <th>Seleccionar</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr onclick="pickSizeFromChart('7 US')"><td>7.0</td><td>8.5</td><td>40</td><td>25.0 cm</td><td>6.0</td><td><button class="talla-btn" style="padding:4px 10px; font-size:11px;">Elegir</button></td></tr>
                        <tr onclick="pickSizeFromChart('7.5 US')"><td>7.5</td><td>9.0</td><td>40.5</td><td>25.5 cm</td><td>6.5</td><td><button class="talla-btn" style="padding:4px 10px; font-size:11px;">Elegir</button></td></tr>
                        <tr onclick="pickSizeFromChart('8 US')"><td>8.0</td><td>9.5</td><td>41</td><td>26.0 cm</td><td>7.0</td><td><button class="talla-btn" style="padding:4px 10px; font-size:11px;">Elegir</button></td></tr>
                        <tr onclick="pickSizeFromChart('8.5 US')"><td>8.5</td><td>10.0</td><td>42</td><td>26.5 cm</td><td>7.5</td><td><button class="talla-btn" style="padding:4px 10px; font-size:11px;">Elegir</button></td></tr>
                        <tr onclick="pickSizeFromChart('9 US')"><td>9.0</td><td>10.5</td><td>42.5</td><td>27.0 cm</td><td>8.0</td><td><button class="talla-btn" style="padding:4px 10px; font-size:11px;">Elegir</button></td></tr>
                        <tr onclick="pickSizeFromChart('9.5 US')"><td>9.5</td><td>11.0</td><td>43</td><td>27.5 cm</td><td>8.5</td><td><button class="talla-btn" style="padding:4px 10px; font-size:11px;">Elegir</button></td></tr>
                        <tr onclick="pickSizeFromChart('10 US')"><td>10.0</td><td>11.5</td><td>44</td><td>28.0 cm</td><td>9.0</td><td><button class="talla-btn" style="padding:4px 10px; font-size:11px;">Elegir</button></td></tr>
                        <tr onclick="pickSizeFromChart('10.5 US')"><td>10.5</td><td>12.0</td><td>44.5</td><td>28.5 cm</td><td>9.5</td><td><button class="talla-btn" style="padding:4px 10px; font-size:11px;">Elegir</button></td></tr>
                        <tr onclick="pickSizeFromChart('11 US')"><td>11.0</td><td>12.5</td><td>45</td><td>29.0 cm</td><td>10.0</td><td><button class="talla-btn" style="padding:4px 10px; font-size:11px;">Elegir</button></td></tr>
                    </tbody>
                </table>
            </div>

            <!-- Tab 2: Tops -->
            <div id="sizeTab-tops" class="size-tab-pane" style="display:none;">
                <p style="font-size:12px; color:#aaa; margin-bottom:12px;">Corte streetwear contemporáneo. Si buscas un fit regular pide tu talla usual; para un fit oversize holgado pide una talla más.</p>
                <table class="size-table">
                    <thead>
                        <tr>
                            <th>Talla</th>
                            <th>Pecho (cm)</th>
                            <th>Largo (cm)</th>
                            <th>Hombros (cm)</th>
                            <th>Recomendación</th>
                            <th>Seleccionar</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr onclick="pickSizeFromChart('S')"><td><strong style="color:var(--rosa-nicky);">S</strong></td><td>96 - 102</td><td>70</td><td>48</td><td>55 - 65 kg</td><td><button class="talla-btn" style="padding:4px 10px; font-size:11px;">Elegir S</button></td></tr>
                        <tr onclick="pickSizeFromChart('M')"><td><strong style="color:var(--rosa-nicky);">M</strong></td><td>104 - 110</td><td>73</td><td>51</td><td>65 - 75 kg</td><td><button class="talla-btn" style="padding:4px 10px; font-size:11px;">Elegir M</button></td></tr>
                        <tr onclick="pickSizeFromChart('L')"><td><strong style="color:var(--rosa-nicky);">L</strong></td><td>112 - 118</td><td>76</td><td>54</td><td>75 - 88 kg</td><td><button class="talla-btn" style="padding:4px 10px; font-size:11px;">Elegir L</button></td></tr>
                        <tr onclick="pickSizeFromChart('XL')"><td><strong style="color:var(--rosa-nicky);">XL</strong></td><td>120 - 128</td><td>79</td><td>57</td><td>88 - 105 kg</td><td><button class="talla-btn" style="padding:4px 10px; font-size:11px;">Elegir XL</button></td></tr>
                    </tbody>
                </table>
            </div>

            <!-- Tab 3: Bottoms -->
            <div id="sizeTab-bottoms" class="size-tab-pane" style="display:none;">
                <table class="size-table">
                    <thead>
                        <tr>
                            <th>Talla US</th>
                            <th>Cintura (cm)</th>
                            <th>Cadera (cm)</th>
                            <th>Largo (cm)</th>
                            <th>Equivalente</th>
                            <th>Seleccionar</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr onclick="pickSizeFromChart('28')"><td><strong style="color:var(--rosa-nicky);">28</strong></td><td>71 - 76</td><td>90 - 94</td><td>100</td><td>XS / S</td><td><button class="talla-btn" style="padding:4px 10px; font-size:11px;">Elegir 28</button></td></tr>
                        <tr onclick="pickSizeFromChart('30')"><td><strong style="color:var(--rosa-nicky);">30</strong></td><td>77 - 81</td><td>95 - 99</td><td>102</td><td>S / M</td><td><button class="talla-btn" style="padding:4px 10px; font-size:11px;">Elegir 30</button></td></tr>
                        <tr onclick="pickSizeFromChart('32')"><td><strong style="color:var(--rosa-nicky);">32</strong></td><td>82 - 87</td><td>100 - 104</td><td>104</td><td>M / L</td><td><button class="talla-btn" style="padding:4px 10px; font-size:11px;">Elegir 32</button></td></tr>
                        <tr onclick="pickSizeFromChart('34')"><td><strong style="color:var(--rosa-nicky);">34</strong></td><td>88 - 93</td><td>105 - 110</td><td>106</td><td>L / XL</td><td><button class="talla-btn" style="padding:4px 10px; font-size:11px;">Elegir 34</button></td></tr>
                    </tbody>
                </table>
            </div>

            <!-- Tab 4: Tips -->
            <div id="sizeTab-tips" class="size-tab-pane" style="display:none;">
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:15px;">
                    <div style="background:#1c1c1f; padding:15px; border-radius:10px; border:1px solid #27272a;">
                        <h4 style="color:var(--rosa-nicky); margin-top:0;"><i class="fa-solid fa-shoe-prints"></i> ¿Cómo medir tu pie?</h4>
                        <p style="font-size:12px; color:#ccc; line-height:1.6;">
                            1. Coloca un papel pegado a la pared en el suelo.<br>
                            2. Pon tu pie descalzo sobre el papel con el talón tocando la pared.<br>
                            3. Marca el punto más largo de tu dedo y mide los centímetros con una regla.<br>
                            4. Agrega 0.5 cm para mayor comodidad al caminar.
                        </p>
                    </div>
                    <div style="background:#1c1c1f; padding:15px; border-radius:10px; border:1px solid #27272a;">
                        <h4 style="color:var(--rosa-nicky); margin-top:0;"><i class="fa-solid fa-shirt"></i> ¿Cómo medir el pecho?</h4>
                        <p style="font-size:12px; color:#ccc; line-height:1.6;">
                            1. Toma una cinta métrica flexible.<br>
                            2. Pásala por debajo de tus axilas rodeando la parte más ancha del pecho.<br>
                            3. Mantén la cinta horizontal y relajada, sin apretar el torso.<br>
                            4. Compara el número en cm con nuestra tabla de tallas.
                        </p>
                    </div>
                </div>
            </div>

            <div class="tip-box">
                💡 <strong>¿Duda con tu talla en Panamá?</strong> Si tienes dudas entre dos tallas, escríbenos al WhatsApp y te enviamos fotos con cinta métrica de la prenda real antes de despachar.
            </div>
        </div>
    </div>
  <script src="chatbot.js?v=4.1"></script>
</body>
</html>