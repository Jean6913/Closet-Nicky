<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login_admin.php');
    exit;
}

require_once __DIR__ . '/../includes/db.php';

// Validar que un administrador está logueado (Por simplicidad en esta demo, no exigiremos login, pero en prod debería)
// session_start();
// if (!isset($_SESSION['admin_id'])) { header('Location: login_admin.php'); exit; }

// Obtener estadísticas
$today = date('Y-m-d');
$month = date('Y-m');

$stats = [
    'ventas_diarias' => 0,
    'ventas_mensuales' => 0,
    'ingresos_totales' => 0,
    'clientes' => 0,
    'pedidos_pendientes' => 0
];

// Ventas diarias (asumiendo que fecha_pedido es DATETIME)
$res_diarias = mysqli_query($conexion, "SELECT SUM(total) as t FROM pedidos WHERE DATE(fecha_pedido) = '$today'");
if ($r = mysqli_fetch_assoc($res_diarias)) $stats['ventas_diarias'] = $r['t'] ?? 0;

// Ventas mensuales
$res_mensual = mysqli_query($conexion, "SELECT SUM(total) as t FROM pedidos WHERE DATE_FORMAT(fecha_pedido, '%Y-%m') = '$month'");
if ($r = mysqli_fetch_assoc($res_mensual)) $stats['ventas_mensuales'] = $r['t'] ?? 0;

// Ingresos totales
$res_totales = mysqli_query($conexion, "SELECT SUM(total) as t FROM pedidos");
if ($r = mysqli_fetch_assoc($res_totales)) $stats['ingresos_totales'] = $r['t'] ?? 0;

// Clientes
$res_clientes = mysqli_query($conexion, "SELECT COUNT(*) as c FROM usuarios");
if ($r = mysqli_fetch_assoc($res_clientes)) $stats['clientes'] = $r['c'] ?? 0;

// Pedidos pendientes
$res_pendientes = mysqli_query($conexion, "SELECT COUNT(*) as c FROM pedidos WHERE estado = 'Recibido'");
if ($r = mysqli_fetch_assoc($res_pendientes)) $stats['pedidos_pendientes'] = $r['c'] ?? 0;
$seccion = $_GET['sec'] ?? 'dashboard';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cambiar_estado') {
    $pedido_id = intval($_POST['pedido_id']);
    $nuevo_estado = trim($_POST['nuevo_estado'] ?? '');
    
    // Lista blanca de estados válidos
    $estados_permitidos = ['Recibido', 'Preparando', 'En Camino', 'Entregado', 'Cancelado'];
    if (in_array($nuevo_estado, $estados_permitidos) && $pedido_id > 0) {
        $stmt_estado = mysqli_prepare($conexion, "UPDATE pedidos SET estado = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt_estado, "si", $nuevo_estado, $pedido_id);
        mysqli_stmt_execute($stmt_estado);
        mysqli_stmt_close($stmt_estado);
        $msg_exito = "Estado del pedido #$pedido_id actualizado a $nuevo_estado.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel Administrativo - El Clóset de Nicky</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f4f7f6; margin: 0; padding: 0; display: flex; }
        .sidebar { width: 250px; background-color: #121212; color: #fff; height: 100vh; padding-top: 20px; position: fixed; overflow-y:auto;}
        .sidebar h2 { text-align: center; color: #ff007f; margin-bottom: 30px; font-size: 1.5rem; }
        .sidebar ul { list-style: none; padding: 0; margin:0;}
        .sidebar ul li a { display: block; padding: 15px 20px; border-bottom: 1px solid #222; cursor: pointer; transition: 0.3s; color:#fff; text-decoration:none; }
        .sidebar ul li a:hover, .sidebar ul li a.active { background-color: #ff007f; color: #fff; }
        .sidebar ul li i { margin-right: 10px; width: 20px; text-align: center;}
        
        .main-content { margin-left: 250px; padding: 30px; width: calc(100% - 250px); box-sizing: border-box; min-height: 100vh;}
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .header h1 { color: #333; margin: 0; }
        
        .dashboard-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-bottom: 40px; }
        .card { background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); display: flex; align-items: center; justify-content: space-between; }
        .card .info h3 { margin: 0; font-size: 1.8rem; color: #333; }
        .card .info p { margin: 5px 0 0; color: #888; font-size: 0.9rem; text-transform: uppercase; }
        .card .icon { font-size: 2.5rem; color: #ff007f; opacity: 0.8; }
        
        table { width: 100%; background: #fff; border-collapse: collapse; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.05); margin-bottom: 20px;}
        table th, table td { padding: 15px; text-align: left; border-bottom: 1px solid #eee; }
        table th { background-color: #121212; color: #fff; }
        table tr:hover { background-color: #f9f9f9; }
        .badge { padding: 5px 10px; border-radius: 20px; font-size: 0.8rem; font-weight: bold; }
        .badge.pend { background: #ffeaa7; color: #d35400; }
        .badge.done { background: #55efc4; color: #00b894; }
        .btn-small { background: #ff007f; color: #fff; border: none; padding: 5px 10px; border-radius: 5px; cursor: pointer; }
        .alert { padding: 15px; background: #d4edda; color: #155724; border-radius: 5px; margin-bottom: 20px; border: 1px solid #c3e6cb;}

        /* ========== PRODUCTOS SECTION ========== */
        .prod-toolbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 12px; }
        .prod-toolbar h2 { margin: 0; color: #333; }
        .btn-add { background: #ff007f; color: #fff; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-size: 0.95rem; font-weight: 600; display: flex; align-items: center; gap: 8px; transition: background 0.2s; }
        .btn-add:hover { background: #d4006a; }
        .prod-search { padding: 9px 14px; border: 1px solid #ddd; border-radius: 8px; font-size: 0.9rem; width: 220px; outline: none; }
        .prod-search:focus { border-color: #ff007f; }
        .prod-img-thumb { width: 52px; height: 52px; object-fit: cover; border-radius: 8px; border: 2px solid #eee; background: #f4f4f4; }
        .prod-actions { display: flex; gap: 8px; }
        .btn-edit { background: #3498db; color: #fff; border: none; padding: 6px 12px; border-radius: 6px; cursor: pointer; font-size: 0.82rem; }
        .btn-edit:hover { background: #2980b9; }
        .btn-del { background: #e74c3c; color: #fff; border: none; padding: 6px 12px; border-radius: 6px; cursor: pointer; font-size: 0.82rem; }
        .btn-del:hover { background: #c0392b; }
        .badge-stock-ok  { background: #d4edda; color: #155724; padding: 3px 8px; border-radius: 20px; font-size: 0.78rem; font-weight: 600; }
        .badge-stock-low { background: #fff3cd; color: #856404; padding: 3px 8px; border-radius: 20px; font-size: 0.78rem; font-weight: 600; }
        .badge-stock-out { background: #f8d7da; color: #721c24; padding: 3px 8px; border-radius: 20px; font-size: 0.78rem; font-weight: 600; }
        .badge-oferta    { background: #ff007f; color: #fff; padding: 3px 8px; border-radius: 20px; font-size: 0.75rem; font-weight: 700; }

        /* Modal */
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.55); z-index: 1000; align-items: center; justify-content: center; }
        .modal-overlay.open { display: flex; }
        .modal-box { background: #fff; border-radius: 14px; padding: 30px; width: 100%; max-width: 620px; max-height: 90vh; overflow-y: auto; box-shadow: 0 20px 60px rgba(0,0,0,0.25); position: relative; }
        .modal-box h3 { margin: 0 0 20px; color: #333; font-size: 1.3rem; border-bottom: 2px solid #ff007f; padding-bottom: 10px; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .form-grid .full { grid-column: 1 / -1; }
        .form-group label { display: block; font-size: 0.82rem; font-weight: 600; color: #555; margin-bottom: 5px; text-transform: uppercase; letter-spacing: 0.03em; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 0.9rem; outline: none; box-sizing: border-box; transition: border 0.2s; }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { border-color: #ff007f; }
        .form-group textarea { resize: vertical; min-height: 70px; }
        .img-preview { width: 100%; height: 130px; object-fit: cover; border-radius: 8px; border: 2px dashed #ddd; margin-top: 8px; background: #f9f9f9; display: block; }
        .modal-footer { display: flex; gap: 12px; justify-content: flex-end; margin-top: 24px; }
        .btn-cancel { background: #f4f4f4; color: #555; border: none; padding: 10px 22px; border-radius: 8px; cursor: pointer; font-size: 0.9rem; font-weight: 600; }
        .btn-cancel:hover { background: #e0e0e0; }
        .btn-save { background: #ff007f; color: #fff; border: none; padding: 10px 28px; border-radius: 8px; cursor: pointer; font-size: 0.9rem; font-weight: 700; }
        .btn-save:hover { background: #d4006a; }
        .prod-count { color: #888; font-size: 0.88rem; }

        /* Confirm delete */
        .confirm-box { background: #fff; border-radius: 14px; padding: 30px; width: 100%; max-width: 400px; text-align: center; box-shadow: 0 20px 60px rgba(0,0,0,0.25); }
        .confirm-box h3 { color: #e74c3c; margin: 0 0 10px; }
        .confirm-box p { color: #555; margin: 0 0 24px; }
        .confirm-actions { display: flex; gap: 12px; justify-content: center; }
        table tr.hidden-row { display: none; }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2>EL CLÓSET DE <span style="color:#fff;">NICKY</span></h2>
        <ul>
            <li><a href="?sec=dashboard" class="<?= $seccion=='dashboard'?'active':'' ?>"><i class="fas fa-home"></i> Dashboard</a></li>
            <li><a href="?sec=pedidos" class="<?= $seccion=='pedidos'?'active':'' ?>"><i class="fas fa-shopping-cart"></i> Pedidos</a></li>
            <li><a href="?sec=devoluciones" class="<?= $seccion=='devoluciones'?'active':'' ?>"><i class="fas fa-undo"></i> Devoluciones</a></li>
            <li><a href="?sec=productos" class="<?= $seccion=='productos'?'active':'' ?>"><i class="fas fa-box"></i> Productos</a></li>
            <li><a href="index.html"><i class="fas fa-store"></i> Ver Tienda</a></li>
        </ul>
    </div>
    
    <div class="main-content">
        <div class="header">
            <h1>Panel de Control</h1>
            <div style="background:#fff; padding:10px 20px; border-radius:20px; box-shadow:0 2px 5px rgba(0,0,0,0.1);">
                <i class="fas fa-user-circle"></i> Administrador
            </div>
        </div>
        
        <?php if(!empty($msg_exito)): ?>
            <div class="alert"><?= $msg_exito ?></div>
        <?php endif; ?>

        <?php if ($seccion === 'dashboard'): ?>
            <!-- DASHBOARD -->
            <div class="dashboard-cards">
                <div class="card">
                    <div class="info">
                        <h3>$<?php echo number_format($stats['ventas_diarias'], 2); ?></h3>
                        <p>Ventas Hoy</p>
                    </div>
                    <div class="icon"><i class="fas fa-dollar-sign"></i></div>
                </div>
                <div class="card">
                    <div class="info">
                        <h3>$<?php echo number_format($stats['ventas_mensuales'], 2); ?></h3>
                        <p>Ventas del Mes</p>
                    </div>
                    <div class="icon"><i class="fas fa-chart-line"></i></div>
                </div>
                <div class="card">
                    <div class="info">
                        <h3><?php echo $stats['pedidos_pendientes']; ?></h3>
                        <p>Pedidos Nuevos</p>
                    </div>
                    <div class="icon"><i class="fas fa-shopping-bag"></i></div>
                </div>
                <div class="card">
                    <div class="info">
                        <h3><?php echo $stats['clientes']; ?></h3>
                        <p>Clientes Registrados</p>
                    </div>
                    <div class="icon"><i class="fas fa-users"></i></div>
                </div>
            </div>
            
            <!-- CHARTS SECTION -->
            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-bottom: 30px;">
                <div style="background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.05);">
                    <h3 style="margin-top:0; color:#333; font-size:1.2rem;">Ventas de los Últimos 7 Días</h3>
                    <canvas id="ventasChart" height="100"></canvas>
                </div>
                <div style="background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.05);">
                    <h3 style="margin-top:0; color:#333; font-size:1.2rem;">Estado de Pedidos</h3>
                    <canvas id="estadoChart"></canvas>
                </div>
            </div>
            
            <h2>Últimos Pedidos Recibidos</h2>
            <table>
                <tr>
                    <th>N° Pedido</th>
                    <th>Cliente</th>
                    <th>Fecha</th>
                    <th>Total</th>
                    <th>Estado</th>
                </tr>
                <?php
                $res = mysqli_query($conexion, "SELECT * FROM pedidos ORDER BY id DESC LIMIT 5");
                while($row = mysqli_fetch_assoc($res)) {
                    $statusClass = $row['estado'] == 'Recibido' ? 'pend' : 'done';
                    echo "<tr>
                        <td>{$row['numero_pedido']}</td>
                        <td>{$row['nombre_cliente']}</td>
                        <td>{$row['fecha_pedido']}</td>
                        <td>$" . number_format($row['total'], 2) . "</td>
                        <td><span class='badge {$statusClass}'>{$row['estado']}</span></td>
                    </tr>";
                }
                ?>
            </table>
            <a href="?sec=pedidos" style="color:#ff007f; text-decoration:none; font-weight:bold;">Ver todos los pedidos →</a>

        <?php elseif ($seccion === 'pedidos'): ?>
            <!-- GESTIÓN DE PEDIDOS -->
            <h2>Gestión de Pedidos</h2>
            <table>
                <tr>
                    <th>N° Pedido</th>
                    <th>Cliente / Info</th>
                    <th>Total</th>
                    <th>Estado Actual</th>
                    <th>Acción</th>
                </tr>
                <?php
                $res = mysqli_query($conexion, "SELECT * FROM pedidos ORDER BY id DESC");
                while($row = mysqli_fetch_assoc($res)) {
                    $statusClass = $row['estado'] == 'Recibido' ? 'pend' : 'done';
                    echo "<tr>
                        <td>{$row['numero_pedido']}<br><span style='font-size:0.8rem;color:#888;'>{$row['fecha_pedido']}</span></td>
                        <td>
                            <strong>{$row['nombre_cliente']}</strong><br>
                            <span style='font-size:0.85rem'>{$row['direccion']}</span>
                        </td>
                        <td>$" . number_format($row['total'], 2) . "</td>
                        <td><span class='badge {$statusClass}'>{$row['estado']}</span></td>
                        <td>
                            <form method='POST' style='display:flex; gap:10px; align-items:center;'>
                                <input type='hidden' name='action' value='cambiar_estado'>
                                <input type='hidden' name='pedido_id' value='{$row['id']}'>
                                <select name='nuevo_estado' style='padding:5px; border-radius:5px;'>
                                    <option value='Recibido' " . ($row['estado']=='Recibido'?'selected':'') . ">Recibido</option>
                                    <option value='En Preparación' " . ($row['estado']=='En Preparación'?'selected':'') . ">En Preparación</option>
                                    <option value='Enviado' " . ($row['estado']=='Enviado'?'selected':'') . ">Enviado</option>
                                    <option value='Entregado' " . ($row['estado']=='Entregado'?'selected':'') . ">Entregado</option>
                                </select>
                                <button type='submit' class='btn-small'><i class='fas fa-save'></i></button>
                            </form>
                            <a href='factura.php?orden={$row['numero_pedido']}' target='_blank' style='display:inline-block; margin-top:5px; font-size:0.85rem; color:#ff007f;'><i class='fas fa-file-pdf'></i> Ver Factura</a>
                        </td>
                    </tr>";
                }
                ?>
            </table>

        <?php elseif ($seccion === 'devoluciones'): ?>
            <!-- GESTIÓN DE DEVOLUCIONES -->
            <h2>Solicitudes de Devolución</h2>
            <table>
                <tr>
                    <th>ID</th>
                    <th>N° Pedido</th>
                    <th>Motivo / Descripción</th>
                    <th>Evidencia</th>
                    <th>Fecha Solicitud</th>
                </tr>
                <?php
                $res = mysqli_query($conexion, "SELECT d.*, p.numero_pedido FROM devoluciones d JOIN pedidos p ON d.pedido_id = p.id ORDER BY d.fecha_solicitud DESC");
                if (mysqli_num_rows($res) == 0) {
                    echo "<tr><td colspan='5' style='text-align:center;'>No hay solicitudes de devolución pendientes.</td></tr>";
                }
                while($row = mysqli_fetch_assoc($res)) {
                    $fotoUrl = str_replace('../', '', $row['foto'] ?? '');
                    echo "<tr>
                        <td>#{$row['id']}</td>
                        <td>{$row['numero_pedido']}</td>
                        <td><strong>{$row['motivo']}</strong><br><span style='font-size:0.85rem'>{$row['descripcion']}</span></td>
                        <td><a href='{$fotoUrl}' target='_blank'><img src='{$fotoUrl}' style='max-width:80px; border-radius:5px;'></a></td>
                        <td>{$row['fecha_solicitud']}</td>
                    </tr>";
                }
                ?>
            </table>
        <?php elseif ($seccion === 'productos'): ?>
            <!-- ========== PRODUCTOS CRUD ========== -->
            <div class="prod-toolbar">
                <div>
                    <h2><i class="fas fa-box" style="color:#ff007f"></i> Gestión de Productos</h2>
                    <span class="prod-count" id="prodCount">Cargando…</span>
                </div>
                <div style="display:flex; gap:12px; align-items:center;">
                    <input type="text" class="prod-search" id="prodSearch" placeholder="🔍 Buscar producto…" oninput="filterProds(this.value)">
                    <button class="btn-add" onclick="openModal()">
                        <i class="fas fa-plus"></i> Agregar Producto
                    </button>
                </div>
            </div>

            <div style="overflow-x:auto;">
                <table id="prodTable">
                    <tr>
                        <th style="width:60px">Img</th>
                        <th>Nombre</th>
                        <th>Categoría</th>
                        <th>Precio</th>
                        <th>Stock</th>
                        <th>Marca</th>
                        <th style="width:140px">Acciones</th>
                    </tr>
                    <tbody id="prodTableBody">
                        <tr><td colspan="7" style="text-align:center; padding:30px; color:#888;"><i class="fas fa-spinner fa-spin"></i> Cargando productos…</td></tr>
                    </tbody>
                </table>
            </div>

            <!-- ========== MODAL AGREGAR/EDITAR ========== -->
            <div class="modal-overlay" id="modalOverlay">
                <div class="modal-box">
                    <h3 id="modalTitle"><i class="fas fa-plus-circle" style="color:#ff007f"></i> Agregar Producto</h3>
                    <input type="hidden" id="prodId">
                    <div class="form-grid">
                        <div class="form-group full">
                            <label>Nombre del Producto *</label>
                            <input type="text" id="fNombre" placeholder="Ej. Zapatillas Nike Air Max">
                        </div>
                        <div class="form-group">
                            <label>Categoría *</label>
                            <select id="fCategoria">
                                <?php
                                $cats = mysqli_query($conexion, "SELECT * FROM categorias ORDER BY nombre");
                                while ($c = mysqli_fetch_assoc($cats)) {
                                    echo "<option value='{$c['id']}'>{$c['nombre']}</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Marca</label>
                            <input type="text" id="fMarca" placeholder="Nike, Adidas, Puma…">
                        </div>
                        <div class="form-group">
                            <label>Precio Normal ($) *</label>
                            <input type="number" id="fPrecio" placeholder="0.00" min="0" step="0.01">
                        </div>
                        <div class="form-group">
                            <label>Precio Oferta ($) <span style="color:#888;font-weight:400">(opcional)</span></label>
                            <input type="number" id="fPrecioOferta" placeholder="Dejar vacío si no aplica" min="0" step="0.01">
                        </div>
                        <div class="form-group">
                            <label>Stock</label>
                            <input type="number" id="fStock" placeholder="0" min="0">
                        </div>
                        <div class="form-group">
                            <label>Tallas disponibles</label>
                            <input type="text" id="fTalla" placeholder="38,39,40,41 o Única">
                        </div>
                        <div class="form-group">
                            <label>Colores disponibles</label>
                            <input type="text" id="fColor" placeholder="Negro, Blanco, Rojo">
                        </div>
                        <div class="form-group full">
                            <label>URL de la Imagen</label>
                            <input type="text" id="fImagen" placeholder="https://... o img/nombre.jpg" oninput="previewImg(this.value)">
                            <img id="imgPreview" class="img-preview" src="" alt="Vista previa" style="display:none;">
                        </div>
                        <div class="form-group full">
                            <label>Descripción</label>
                            <textarea id="fDescripcion" placeholder="Describe el producto…"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn-cancel" onclick="closeModal()">Cancelar</button>
                        <button class="btn-save" onclick="saveProduct()"><i class="fas fa-save"></i> Guardar</button>
                    </div>
                </div>
            </div>

            <!-- ========== MODAL CONFIRMAR BORRAR ========== -->
            <div class="modal-overlay" id="confirmOverlay">
                <div class="confirm-box">
                    <div style="font-size:3rem; margin-bottom:10px">🗑️</div>
                    <h3>¿Eliminar Producto?</h3>
                    <p id="confirmMsg">Esta acción no se puede deshacer.</p>
                    <div class="confirm-actions">
                        <button class="btn-cancel" onclick="closeConfirm()">Cancelar</button>
                        <button class="btn-del" id="confirmDelBtn">Sí, Eliminar</button>
                    </div>
                </div>
            </div>

            <script>
            let allProds = [];
            let deleteProdId = null;

            // ── Cargar productos ──────────────────────────────────────────
            async function loadProds() {
                try {
                    const res = await fetch('../includes/api_admin_productos.php');
                    allProds = await res.json();
                    if (!Array.isArray(allProds)) { allProds = []; }
                    renderTable(allProds);
                } catch(e) {
                    document.getElementById('prodTableBody').innerHTML =
                        '<tr><td colspan="7" style="text-align:center;color:#e74c3c;">Error al cargar productos. Asegúrate de estar en sesión de administrador.</td></tr>';
                }
            }

            function renderTable(items) {
                const tbody = document.getElementById('prodTableBody');
                document.getElementById('prodCount').textContent = items.length + ' producto' + (items.length !== 1 ? 's' : '');
                if (!items.length) {
                    tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:30px;color:#888;">No se encontraron productos.</td></tr>';
                    return;
                }
                tbody.innerHTML = items.map(p => {
                    const imgSrc = p.imagen
                        ? (p.imagen.startsWith('http') ? p.imagen : '../assets/img/' + p.imagen)
                        : 'https://images.unsplash.com/photo-1608231387042-66d1773070a5?w=80';

                    let stockBadge;
                    if      (p.stock <= 0)  stockBadge = `<span class="badge-stock-out">Sin Stock</span>`;
                    else if (p.stock <= 5)  stockBadge = `<span class="badge-stock-low">${p.stock} bajo</span>`;
                    else                    stockBadge = `<span class="badge-stock-ok">${p.stock}</span>`;

                    const ofertaTag = p.es_oferta ? '<span class="badge-oferta">OFERTA</span> ' : '';
                    const precio    = p.precio_oferta
                        ? `<span style="color:#ff007f;font-weight:700">$${parseFloat(p.precio_oferta).toFixed(2)}</span><br><s style="color:#aaa;font-size:0.8rem">$${parseFloat(p.precio).toFixed(2)}</s>`
                        : `<strong>$${parseFloat(p.precio).toFixed(2)}</strong>`;

                    return `<tr data-name="${p.nombre.toLowerCase()}" data-cat="${(p.categoria||'').toLowerCase()}" data-marca="${(p.marca||'').toLowerCase()}">
                        <td><img class="prod-img-thumb" src="${imgSrc}" alt="${p.nombre}" onerror="this.src='https://images.unsplash.com/photo-1608231387042-66d1773070a5?w=80'"></td>
                        <td>${ofertaTag}<strong>${p.nombre}</strong><br><span style="font-size:0.8rem;color:#888">${p.descripcion ? p.descripcion.substring(0,50)+'…' : ''}</span></td>
                        <td>${p.categoria || '-'}</td>
                        <td>${precio}</td>
                        <td>${stockBadge}</td>
                        <td>${p.marca || '-'}</td>
                        <td>
                            <div class="prod-actions">
                                <button class="btn-edit" onclick='editProd(${JSON.stringify(p)})'><i class="fas fa-edit"></i> Editar</button>
                                <button class="btn-del"  onclick="confirmDelete(${p.id}, '${p.nombre.replace(/'/g,"\\'")}')"><i class="fas fa-trash"></i></button>
                            </div>
                        </td>
                    </tr>`;
                }).join('');
            }

            // ── Búsqueda local ────────────────────────────────────────────
            function filterProds(q) {
                q = q.toLowerCase().trim();
                const rows = document.querySelectorAll('#prodTableBody tr[data-name]');
                let visible = 0;
                rows.forEach(row => {
                    const match = !q
                        || row.dataset.name.includes(q)
                        || row.dataset.cat.includes(q)
                        || row.dataset.marca.includes(q);
                    row.style.display = match ? '' : 'none';
                    if (match) visible++;
                });
                document.getElementById('prodCount').textContent = visible + ' producto' + (visible !== 1 ? 's' : '');
            }

            // ── Modal Agregar/Editar ──────────────────────────────────────
            function openModal(prod = null) {
                document.getElementById('prodId').value         = '';
                document.getElementById('fNombre').value        = '';
                document.getElementById('fCategoria').value     = document.getElementById('fCategoria').options[0]?.value || 1;
                document.getElementById('fMarca').value         = '';
                document.getElementById('fPrecio').value        = '';
                document.getElementById('fPrecioOferta').value  = '';
                document.getElementById('fStock').value         = '0';
                document.getElementById('fTalla').value         = '';
                document.getElementById('fColor').value         = '';
                document.getElementById('fImagen').value        = '';
                document.getElementById('fDescripcion').value   = '';
                document.getElementById('imgPreview').style.display = 'none';
                document.getElementById('modalTitle').innerHTML = '<i class="fas fa-plus-circle" style="color:#ff007f"></i> Agregar Producto';
                document.getElementById('modalOverlay').classList.add('open');
                document.getElementById('fNombre').focus();
            }

            function editProd(p) {
                document.getElementById('prodId').value         = p.id;
                document.getElementById('fNombre').value        = p.nombre;
                document.getElementById('fCategoria').value     = p.categoria_id;
                document.getElementById('fMarca').value         = p.marca || '';
                document.getElementById('fPrecio').value        = p.precio;
                document.getElementById('fPrecioOferta').value  = p.precio_oferta || '';
                document.getElementById('fStock').value         = p.stock;
                document.getElementById('fTalla').value         = p.talla || '';
                document.getElementById('fColor').value         = p.color || '';
                document.getElementById('fImagen').value        = p.imagen || '';
                document.getElementById('fDescripcion').value   = p.descripcion || '';
                document.getElementById('modalTitle').innerHTML = '<i class="fas fa-edit" style="color:#3498db"></i> Editar Producto';
                previewImg(p.imagen || '');
                document.getElementById('modalOverlay').classList.add('open');
            }

            function closeModal() {
                document.getElementById('modalOverlay').classList.remove('open');
            }

            function previewImg(url) {
                const preview = document.getElementById('imgPreview');
                if (url && url.trim()) {
                    const src = url.startsWith('http') ? url : '../assets/img/' + url;
                    preview.src = src;
                    preview.style.display = 'block';
                    preview.onerror = () => preview.style.display = 'none';
                } else {
                    preview.style.display = 'none';
                }
            }

            // ── Guardar (crear o actualizar) ──────────────────────────────
            async function saveProduct() {
                const id    = document.getElementById('prodId').value;
                const data  = {
                    id:           id ? parseInt(id) : null,
                    nombre:       document.getElementById('fNombre').value.trim(),
                    categoria_id: parseInt(document.getElementById('fCategoria').value),
                    marca:        document.getElementById('fMarca').value.trim(),
                    precio:       parseFloat(document.getElementById('fPrecio').value) || 0,
                    precio_oferta: document.getElementById('fPrecioOferta').value.trim() || null,
                    stock:        parseInt(document.getElementById('fStock').value) || 0,
                    talla:        document.getElementById('fTalla').value.trim(),
                    color:        document.getElementById('fColor').value.trim(),
                    imagen:       document.getElementById('fImagen').value.trim(),
                    descripcion:  document.getElementById('fDescripcion').value.trim(),
                };

                if (!data.nombre) { alert('El nombre del producto es obligatorio.'); return; }
                if (data.precio <= 0) { alert('El precio debe ser mayor a $0.'); return; }

                const method = id ? 'PUT' : 'POST';
                const btn = document.querySelector('.btn-save');
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Guardando…';

                try {
                    const res  = await fetch('../includes/api_admin_productos.php', {
                        method,
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(data)
                    });
                    const json = await res.json();
                    if (json.success) {
                        closeModal();
                        await loadProds();
                        showToast(id ? '✅ Producto actualizado' : '✅ Producto creado exitosamente');
                    } else {
                        alert('Error: ' + (json.error || 'No se pudo guardar'));
                    }
                } catch(e) {
                    alert('Error de conexión: ' + e.message);
                } finally {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-save"></i> Guardar';
                }
            }

            // ── Borrar ────────────────────────────────────────────────────
            function confirmDelete(id, nombre) {
                deleteProdId = id;
                document.getElementById('confirmMsg').textContent = '¿Eliminar "' + nombre + '"? Esta acción no se puede deshacer.';
                document.getElementById('confirmOverlay').classList.add('open');
            }
            function closeConfirm() {
                document.getElementById('confirmOverlay').classList.remove('open');
                deleteProdId = null;
            }
            document.getElementById('confirmDelBtn').addEventListener('click', async () => {
                if (!deleteProdId) return;
                const btn = document.getElementById('confirmDelBtn');
                btn.disabled = true;
                btn.textContent = 'Eliminando…';
                try {
                    const res  = await fetch('../includes/api_admin_productos.php', {
                        method: 'DELETE',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ id: deleteProdId })
                    });
                    const json = await res.json();
                    if (json.success) {
                        closeConfirm();
                        await loadProds();
                        showToast('🗑️ Producto eliminado');
                    } else {
                        alert('Error: ' + (json.error || 'No se pudo eliminar'));
                    }
                } catch(e) {
                    alert('Error: ' + e.message);
                } finally {
                    btn.disabled = false;
                    btn.textContent = 'Sí, Eliminar';
                }
            });

            // ── Toast notification ────────────────────────────────────────
            function showToast(msg) {
                let t = document.getElementById('adminToast');
                if (!t) {
                    t = document.createElement('div');
                    t.id = 'adminToast';
                    t.style.cssText = 'position:fixed;bottom:30px;right:30px;background:#121212;color:#fff;padding:14px 22px;border-radius:10px;font-size:0.95rem;font-weight:600;z-index:9999;box-shadow:0 8px 24px rgba(0,0,0,0.3);transition:opacity 0.4s;';
                    document.body.appendChild(t);
                }
                t.textContent = msg;
                t.style.opacity = '1';
                clearTimeout(t._timeout);
                t._timeout = setTimeout(() => { t.style.opacity = '0'; }, 2800);
            }

            // ── Cerrar modals con Escape ──────────────────────────────────
            document.addEventListener('keydown', e => {
                if (e.key === 'Escape') { closeModal(); closeConfirm(); }
            });
            document.getElementById('modalOverlay').addEventListener('click', e => {
                if (e.target === document.getElementById('modalOverlay')) closeModal();
            });
            document.getElementById('confirmOverlay').addEventListener('click', e => {
                if (e.target === document.getElementById('confirmOverlay')) closeConfirm();
            });

            // ── Init ──────────────────────────────────────────────────────
            loadProds();
            </script>
        <?php endif; ?>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const ctx1 = document.getElementById('ventasChart');
            if (ctx1) {
                new Chart(ctx1, {
                    type: 'line',
                    data: {
                        // Simulated data for demo purposes
                        labels: ['Día 1', 'Día 2', 'Día 3', 'Día 4', 'Día 5', 'Día 6', 'Hoy'],
                        datasets: [{
                            label: 'Ingresos ($)',
                            data: [125, 210, 180, 320, 290, 450, <?php echo $stats['ventas_diarias']; ?>],
                            borderColor: '#ff007f',
                            backgroundColor: 'rgba(255, 0, 127, 0.1)',
                            borderWidth: 3,
                            tension: 0.4,
                            fill: true,
                            pointBackgroundColor: '#ff007f'
                        }]
                    },
                    options: { responsive: true, plugins: { legend: { display: false } } }
                });
            }

            const ctx2 = document.getElementById('estadoChart');
            if (ctx2) {
                new Chart(ctx2, {
                    type: 'doughnut',
                    data: {
                        labels: ['Pendientes', 'Enviados', 'Entregados'],
                        datasets: [{
                            data: [<?php echo $stats['pedidos_pendientes']; ?>, 5, 12],
                            backgroundColor: ['#f39c12', '#3498db', '#2ecc71'],
                            borderWidth: 0
                        }]
                    },
                    options: { responsive: true, cutout: '70%' }
                });
            }
        });
    </script>
</body>
</html>
