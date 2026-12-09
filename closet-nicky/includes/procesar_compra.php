<?php
session_start();
require_once __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
    exit;
}

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data || !is_array($data)) {
    echo json_encode(['success' => false, 'message' => 'Datos inválidos enviados al servidor.']);
    exit;
}

$nombre      = trim($data['nombre'] ?? '');
$telefono    = trim($data['telefono'] ?? '');
$correo      = trim($data['correo'] ?? '');
$provincia   = trim($data['provincia'] ?? '');
$distrito    = trim($data['distrito'] ?? '');
$direccion   = trim($data['direccion'] ?? '');
$metodoEnvio = trim($data['metodoEnvio'] ?? 'Estándar');
$metodoPago  = trim($data['metodoPago'] ?? 'efectivo');
$codigo_cupon = trim(strtoupper($data['codigo_cupon'] ?? ''));

$cart = isset($data['cart']) && is_array($data['cart']) ? $data['cart'] : [];

if (empty($nombre) || empty($telefono) || empty($provincia) || empty($direccion)) {
    echo json_encode(['success' => false, 'message' => 'Por favor completa todos los campos de entrega obligatorios.']);
    exit;
}

if (empty($cart)) {
    echo json_encode(['success' => false, 'message' => 'El carrito está vacío.']);
    exit;
}

// 1. Validar productos y calcular subtotal REAL desde la base de datos
$subtotal_calculado = 0.0;
$items_procesados = [];

foreach ($cart as $item) {
    $producto_id = intval($item['id'] ?? 0);
    $cantidad    = max(1, intval($item['qty'] ?? $item['cantidad'] ?? 1));
    $talla       = trim($item['selectedSize'] ?? $item['talla'] ?? 'Única');

    if ($producto_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Identificador de producto inválido en el carrito.']);
        exit;
    }

    $stmt_p = mysqli_prepare($conexion, "SELECT id, nombre, precio, precio_oferta, es_oferta, stock, imagen FROM productos WHERE id = ?");
    mysqli_stmt_bind_param($stmt_p, "i", $producto_id);
    mysqli_stmt_execute($stmt_p);
    $res_p = mysqli_stmt_get_result($stmt_p);
    $prod_db = mysqli_fetch_assoc($res_p);
    mysqli_stmt_close($stmt_p);

    if (!$prod_db) {
        echo json_encode(['success' => false, 'message' => "El producto con ID #$producto_id ya no existe en el catálogo."]);
        exit;
    }

    if ($prod_db['stock'] < $cantidad) {
        echo json_encode([
            'success' => false,
            'message' => "Stock insuficiente para '{$prod_db['nombre']}'. Disponibles: {$prod_db['stock']} unidad(es)."
        ]);
        exit;
    }

    // Precio unitario real según ofertas activas en la BD
    $precio_unitario = floatval($prod_db['precio']);
    if (!empty($prod_db['es_oferta']) && !empty($prod_db['precio_oferta']) && floatval($prod_db['precio_oferta']) > 0) {
        $precio_unitario = floatval($prod_db['precio_oferta']);
    }

    $linea_total = round($precio_unitario * $cantidad, 2);
    $subtotal_calculado += $linea_total;

    $items_procesados[] = [
        'id'             => $prod_db['id'],
        'nombre'         => $prod_db['nombre'],
        'precio_unitario'=> $precio_unitario,
        'cantidad'       => $cantidad,
        'talla'          => $talla,
        'imagen'         => $prod_db['imagen'] ?? ''
    ];
}

// 2. Validar Cupón si fue enviado
$descuento = 0.0;
if (!empty($codigo_cupon)) {
    $stmt_c = mysqli_prepare($conexion, "SELECT * FROM cupones WHERE codigo = ? AND activo = 1 LIMIT 1");
    mysqli_stmt_bind_param($stmt_c, "s", $codigo_cupon);
    mysqli_stmt_execute($stmt_c);
    $res_c = mysqli_stmt_get_result($stmt_c);
    $cupon_db = mysqli_fetch_assoc($res_c);
    mysqli_stmt_close($stmt_c);

    if ($cupon_db) {
        $tipo_cupon = $cupon_db['tipo'] ?? 'porcentaje';
        $val_cupon  = floatval($cupon_db['valor'] ?? 0);

        if ($tipo_cupon === 'porcentaje') {
            $descuento = round($subtotal_calculado * ($val_cupon / 100), 2);
        } elseif ($tipo_cupon === 'monto_fijo') {
            $descuento = min($subtotal_calculado, $val_cupon);
        }
    } else {
        $codigo_cupon = ''; // Cupón inválido, se descarta
    }
}

// 3. Impuestos (ITBMS 7% en Panamá sobre el monto gravable) y Envío
$costo_envio    = max(0.0, floatval($data['costo_envio'] ?? $data['shipping'] ?? 0.0));
$base_imponible = max(0.0, $subtotal_calculado - $descuento);
$impuestos      = round($base_imponible * 0.07, 2);
$total          = round($base_imponible + $impuestos + $costo_envio, 2);

$numero_pedido = 'NICKY-' . strtoupper(uniqid());
$usuario_id    = isset($_SESSION['usuario_id']) ? intval($_SESSION['usuario_id']) : null;

// 4. Iniciar Transacción Atómica
mysqli_begin_transaction($conexion);

try {
    // Insertar pedido con Prepared Statements
    $sql_pedido = "INSERT INTO pedidos 
        (usuario_id, nombre_cliente, telefono, provincia, distrito, direccion, metodo_envio, metodo_pago, total, numero_pedido, subtotal, impuestos, descuento_cupon, codigo_cupon, estado) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Recibido')";

    $stmt_pedido = mysqli_prepare($conexion, $sql_pedido);
    mysqli_stmt_bind_param(
        $stmt_pedido,
        "isssssssdsddds",
        $usuario_id,
        $nombre,
        $telefono,
        $provincia,
        $distrito,
        $direccion,
        $metodoEnvio,
        $metodoPago,
        $total,
        $numero_pedido,
        $subtotal_calculado,
        $impuestos,
        $descuento,
        $codigo_cupon
    );

    if (!mysqli_stmt_execute($stmt_pedido)) {
        throw new Exception("Error al registrar pedido: " . mysqli_stmt_error($stmt_pedido));
    }
    $pedido_id = mysqli_insert_id($conexion);
    mysqli_stmt_close($stmt_pedido);

    // Insertar cada detalle y decrementar stock de forma segura
    $stmt_det = mysqli_prepare($conexion, "INSERT INTO detalles_pedido (pedido_id, producto_id, cantidad, precio_unitario, talla) VALUES (?, ?, ?, ?, ?)");
    $stmt_stk = mysqli_prepare($conexion, "UPDATE productos SET stock = stock - ? WHERE id = ? AND stock >= ?");

    $detalles_html = "";

    foreach ($items_procesados as $item) {
        $pid   = $item['id'];
        $cant  = $item['cantidad'];
        $punit = $item['precio_unitario'];
        $tal   = $item['talla'];

        mysqli_stmt_bind_param($stmt_det, "iiids", $pedido_id, $pid, $cant, $punit, $tal);
        if (!mysqli_stmt_execute($stmt_det)) {
            throw new Exception("Error al insertar detalle del pedido: " . mysqli_stmt_error($stmt_det));
        }

        mysqli_stmt_bind_param($stmt_stk, "iii", $cant, $pid, $cant);
        mysqli_stmt_execute($stmt_stk);
        if (mysqli_stmt_affected_rows($stmt_stk) === 0) {
            throw new Exception("Stock insuficiente al procesar '{$item['nombre']}'.");
        }

        $img = "https://images.unsplash.com/photo-1608231387042-66d1773070a5?w=80";
        if (!empty($item['imagen']) && strpos($item['imagen'], 'http') !== false) {
            $img = $item['imagen'];
        }

        $detalles_html .= "
        <tr style='border-bottom: 1px solid #eee;'>
            <td style='padding: 15px 0;'><img src='{$img}' style='width: 60px; height: 60px; border-radius: 8px; object-fit: cover;'></td>
            <td style='padding: 15px 10px; color: #333;'>
                <strong>{$item['nombre']}</strong><br>
                <span style='color: #888; font-size: 12px;'>Talla: {$tal} | Cant: {$cant}</span>
            </td>
            <td style='padding: 15px 0; text-align: right; color: #ff007f; font-weight: bold;'>$" . number_format($punit * $cant, 2) . "</td>
        </tr>";
    }

    mysqli_stmt_close($stmt_det);
    mysqli_stmt_close($stmt_stk);

    // Confirmar transacción
    mysqli_commit($conexion);

    // Enviar correo de confirmación de forma segura (sin exponer PII en archivos web públicos)
    if (!empty($correo) && filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $protocol    = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host_url    = $protocol . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
        $base_path   = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/closet-nicky/includes')), '/');
        $factura_url = $host_url . $base_path . '/public/factura.php?orden=' . urlencode($numero_pedido);

        $asunto = "¡Tu pedido está confirmado! - El Clóset de Nicky";
        $mensaje = "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='utf-8'>
            <style>
                body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; background-color: #f4f4f4; margin: 0; padding: 0; }
                .container { max-width: 600px; margin: 20px auto; background: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
                .header { background: #121212; padding: 30px 20px; text-align: center; color: #ffffff; }
                .header h1 { margin: 0; font-size: 24px; letter-spacing: 1px; }
                .header span { color: #ff007f; }
                .content { padding: 30px; }
                .content h2 { color: #333; margin-top: 0; }
                .content p { color: #555; line-height: 1.6; }
                .order-info { background: #f9f9f9; padding: 15px; border-radius: 8px; margin: 20px 0; border: 1px dashed #ccc; }
                .totals { margin-top: 20px; border-top: 2px solid #121212; padding-top: 15px; }
                .totals div { display: flex; justify-content: space-between; margin-bottom: 8px; color: #555; }
                .totals .grand-total { font-size: 18px; font-weight: bold; color: #121212; margin-top: 10px; border-top: 1px solid #eee; padding-top: 10px; }
                .totals .grand-total span:last-child { color: #ff007f; }
                .footer { background: #121212; padding: 20px; text-align: center; color: #888; font-size: 12px; }
                .btn { display: inline-block; background: #ff007f; color: #ffffff; text-decoration: none; padding: 12px 25px; border-radius: 6px; font-weight: bold; margin-top: 20px; text-align: center; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>EL CLÓSET DE <span>NICKY</span></h1>
                </div>
                <div class='content'>
                    <h2>¡Gracias por comprar en El Clóset de Nicky!</h2>
                    <p>Hola <strong>" . htmlspecialchars($nombre) . "</strong>, tu pedido ha sido recibido y pronto comenzaremos a prepararlo para su envío.</p>
                    
                    <div class='order-info'>
                        <p style='margin: 0;'><strong>N° Pedido:</strong> {$numero_pedido}</p>
                        <p style='margin: 5px 0 0 0;'><strong>Estado:</strong> Recibido</p>
                        <p style='margin: 5px 0 0 0;'><strong>Pago:</strong> " . htmlspecialchars($metodoPago) . "</p>
                        <p style='margin: 5px 0 0 0;'><strong>Envío:</strong> " . htmlspecialchars($metodoEnvio) . "</p>
                    </div>

                    <table style='width: 100%; border-collapse: collapse; margin-top: 20px;'>
                        {$detalles_html}
                    </table>

                    <div class='totals'>
                        <div><span>Subtotal</span> <span>$" . number_format($subtotal_calculado, 2) . "</span></div>
                        " . ($descuento > 0 ? "<div><span>Descuento ({$codigo_cupon})</span> <span style='color:#ff007f'>-$" . number_format($descuento, 2) . "</span></div>" : "") . "
                        <div><span>ITBMS (7%)</span> <span>$" . number_format($impuestos, 2) . "</span></div>
                        <div class='grand-total'><span>Total</span> <span>$" . number_format($total, 2) . "</span></div>
                    </div>

                    <div style='text-align: center; margin-top: 30px;'>
                        <a href='{$factura_url}' class='btn'>Ver / Descargar Factura PDF</a>
                    </div>
                </div>
                <div class='footer'>
                    &copy; " . date('Y') . " El Clóset de Nicky. Todos los derechos reservados.
                </div>
            </div>
        </body>
        </html>";

        $headers  = "MIME-Version: 1.0\r\n";
        $headers .= "Content-type: text/html; charset=UTF-8\r\n";
        $headers .= "From: El Clóset de Nicky <ventas@closetnicky.com>\r\n";
        @mail($correo, $asunto, $mensaje, $headers);
    }

    echo json_encode([
        'success'       => true,
        'message'       => 'Pedido registrado exitosamente.',
        'numero_pedido' => $numero_pedido,
        'subtotal'      => $subtotal_calculado,
        'impuestos'     => $impuestos,
        'descuento'     => $descuento,
        'total'         => $total
    ]);

} catch (Exception $e) {
    mysqli_rollback($conexion);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

mysqli_close($conexion);
?>
