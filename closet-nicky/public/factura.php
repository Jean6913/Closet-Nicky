<?php
require_once __DIR__ . '/../includes/db.php';

$orden = trim($_GET['orden'] ?? '');

if (empty($orden)) {
    die("Número de orden inválido.");
}

$stmt = mysqli_prepare($conexion, "SELECT p.*, u.correo FROM pedidos p LEFT JOIN usuarios u ON p.usuario_id = u.id WHERE p.numero_pedido = ?");
mysqli_stmt_bind_param($stmt, "s", $orden);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$pedido = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$pedido) {
    die("Pedido no encontrado.");
}

// Obtener detalles del pedido
$stmt_items = mysqli_prepare($conexion, "SELECT dp.*, p.nombre FROM detalles_pedido dp LEFT JOIN productos p ON dp.producto_id = p.id WHERE dp.pedido_id = ?");
mysqli_stmt_bind_param($stmt_items, "i", $pedido['id']);
mysqli_stmt_execute($stmt_items);
$res_items = mysqli_stmt_get_result($stmt_items);
$detalles_factura = [];
while ($row_item = mysqli_fetch_assoc($res_items)) {
    $detalles_factura[] = $row_item;
}
mysqli_stmt_close($stmt_items);

// Generar QR enlazado directamente al Seguimiento en Tiempo Real (con detector de escaneo QR)
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$tracking_url = "{$protocol}{$host}/closet-nicky/public/seguimiento.php?orden=" . urlencode($pedido['numero_pedido']) . "&from=qr";
$qr_data = urlencode($tracking_url);
$qr_url = "https://api.qrserver.com/v1/create-qr-code/?size=150x150&data={$qr_data}";

$numero_pedido_js = addslashes($pedido['numero_pedido']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Factura <?php echo htmlspecialchars($pedido['numero_pedido']); ?> - El Closet de Nicky</title>
    <!-- jsPDF + html2canvas para descarga real de PDF -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            margin: 0;
            padding: 30px 20px 60px;
            background: #525659;
        }

        /* ---- Botones de accion ---- */
        .action-buttons {
            display: flex;
            gap: 12px;
            max-width: 820px;
            margin: 0 auto 20px;
            justify-content: center;
        }
        .btn-pdf {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 14px 28px;
            background: #ff007f;
            color: #fff;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 15px;
            font-weight: bold;
            transition: background 0.2s, transform 0.2s;
        }
        .btn-pdf:hover { background: #e60073; transform: translateY(-2px); }
        .btn-print {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 14px 28px;
            background: #444;
            color: #fff;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 15px;
            font-weight: bold;
            transition: background 0.2s, transform 0.2s;
        }
        .btn-print:hover { background: #555; transform: translateY(-2px); }

        /* ---- Factura ---- */
        .invoice-box {
            max-width: 820px;
            margin: 0 auto;
            padding: 40px;
            background: #fff;
            border: 1px solid #eee;
            box-shadow: 0 0 15px rgba(0,0,0,0.2);
            font-size: 15px;
            line-height: 24px;
            color: #555;
        }

        /* Tablas principales */
        .invoice-box table { width: 100%; border-collapse: collapse; text-align: left; line-height: inherit; }
        .invoice-box table td { padding: 6px; vertical-align: top; }
        .invoice-box table tr td:nth-child(2) { text-align: right; }
        .invoice-box table tr.top table td { padding-bottom: 20px; }
        .invoice-box table tr.top table td.title {
            font-size: 30px;
            line-height: 40px;
            color: #121212;
            font-weight: bold;
        }
        .invoice-box table tr.top table td.title span { color: #ff007f; }
        .invoice-box table tr.information table td { padding-bottom: 36px; }
        .invoice-box table tr.heading td { background: #121212; color: #fff; font-weight: bold; padding: 8px 6px; }
        .invoice-box table tr.details td { padding-bottom: 20px; }
        .invoice-box table tr.item td { border-bottom: 1px solid #eee; }
        .invoice-box table tr.item.last td { border-bottom: none; }

        /* Totales */
        .totals-table { width: 300px; float: right; margin-top: 20px; }
        .totals-table td { padding: 5px 10px !important; }
        .totals-table .grand {
            font-size: 1.2em;
            border-top: 2px solid #121212;
            font-weight: bold;
            color: #ff007f;
            padding-top: 8px !important;
        }

        /* Firma + QR */
        .firma-qr {
            clear: both;
            margin-top: 40px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 20px;
        }

        .invoice-footer {
            clear: both;
            margin-top: 50px;
            text-align: center;
            color: #888;
            font-size: 0.85em;
            border-top: 1px solid #eee;
            padding-top: 20px;
        }

        /* ---- Loading overlay ---- */
        .loading-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.75);
            z-index: 9999;
            justify-content: center;
            align-items: center;
            flex-direction: column;
            color: #fff;
            font-size: 18px;
            gap: 16px;
        }
        .spinner {
            width: 52px;
            height: 52px;
            border: 5px solid rgba(255,255,255,0.25);
            border-top-color: #ff007f;
            border-radius: 50%;
            animation: spin 0.9s linear infinite;
        }
        @keyframes spin { to { transform: rotate(360deg); } }

        /* ============================================================
           RESPONSIVE — MOBIL (max 600px)
        ============================================================ */
        @media (max-width: 600px) {
            body {
                padding: 12px 8px 50px;
                background: #f0f0f0;
            }

            /* Botones full-width en movil */
            .action-buttons {
                flex-direction: column;
                gap: 10px;
            }
            .btn-pdf,
            .btn-print {
                width: 100%;
                justify-content: center;
                padding: 16px 20px;
                font-size: 16px;
                border-radius: 10px;
            }

            /* Factura con menos padding */
            .invoice-box {
                padding: 16px 12px;
                font-size: 13px;
                line-height: 19px;
                box-shadow: 0 2px 8px rgba(0,0,0,0.12);
            }

            /* Logo mas pequeno */
            .invoice-box table tr.top table td.title {
                font-size: 18px;
                line-height: 26px;
            }

            /* Tabla de cabecera: apilar logo + datos pedido */
            .invoice-box table tr.top > td { display: block; }
            .invoice-box table tr.top table,
            .invoice-box table tr.top table tbody,
            .invoice-box table tr.top table tr { display: block; width: 100%; }
            .invoice-box table tr.top table td {
                display: block;
                width: 100% !important;
                text-align: left !important;
                padding-right: 0;
            }
            .invoice-box table tr.top table td:last-child { margin-top: 10px; }

            /* Tabla de informacion (empresa vs cliente): apilar */
            .invoice-box table tr.information > td { display: block; }
            .invoice-box table tr.information table,
            .invoice-box table tr.information table tbody,
            .invoice-box table tr.information table tr { display: block; width: 100%; }
            .invoice-box table tr.information table td {
                display: block;
                width: 100% !important;
                text-align: left !important;
                padding-bottom: 14px;
                padding-right: 0;
            }

            /* Método pago/envio: apilar */
            .invoice-box table tr.heading,
            .invoice-box table tr.details { display: block; }
            .invoice-box table tr.heading td,
            .invoice-box table tr.details td {
                display: block;
                width: 100%;
                text-align: left !important;
            }
            .invoice-box table tr.heading td:last-child {
                border-top: 1px solid #333;
            }
            .invoice-box table tr.details td { padding-bottom: 8px; }

            /* Totales: ancho completo, sin float */
            .totals-table {
                float: none;
                width: 100%;
                margin-top: 16px;
            }
            .totals-table td { padding: 6px 2px !important; }
            .totals-table td:last-child { text-align: right; }

            /* Firma + QR: apilar verticalmente */
            .firma-qr {
                flex-direction: column;
                align-items: flex-start;
                margin-top: 24px;
                gap: 16px;
            }
            .firma-qr img { width: 80px; height: 80px; }

            .invoice-footer {
                font-size: 0.78em;
                margin-top: 24px;
                padding-top: 14px;
            }
        }

        /* ============================================================
           RESPONSIVE — TABLET (601px - 768px)
        ============================================================ */
        @media (min-width: 601px) and (max-width: 768px) {
            .invoice-box { padding: 25px 20px; font-size: 14px; }
            .invoice-box table tr.top table td.title { font-size: 24px; }
            .totals-table { width: 240px; }
        }

        /* ---- Print ---- */
        @media print {
            body { background: #fff; padding: 0; }
            .invoice-box {
                box-shadow: none;
                border: none;
                padding: 20px;
                font-size: 13px;
            }
            .action-buttons,
            .loading-overlay { display: none !important; }
            /* Restaurar tablas para impresion */
            .invoice-box table tr.top > td,
            .invoice-box table tr.information > td { display: table-cell; }
            .invoice-box table tr.top table,
            .invoice-box table tr.top table tbody,
            .invoice-box table tr.information table,
            .invoice-box table tr.information table tbody { display: table; }
            .invoice-box table tr.top table tr,
            .invoice-box table tr.information table tr { display: table-row; }
            .invoice-box table tr.top table td,
            .invoice-box table tr.information table td { display: table-cell; width: auto !important; }
            .invoice-box table tr.top table td:last-child { text-align: right !important; }
            .invoice-box table tr.information table td:last-child { text-align: right !important; }
            .invoice-box table tr.heading,
            .invoice-box table tr.details { display: table-row; }
            .invoice-box table tr.heading td,
            .invoice-box table tr.details td { display: table-cell; width: auto; }
            .invoice-box table tr.heading td:last-child { border-top: none; }
            .invoice-box table tr td:nth-child(2) { text-align: right; }
            .totals-table { float: right; width: 280px; }
            .firma-qr { flex-direction: row; align-items: flex-end; }
        }
    </style>
</head>
<body>

    <!-- Loading overlay mientras se genera el PDF -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="spinner"></div>
        <span>Generando PDF, por favor espere...</span>
    </div>

    <!-- Botones de accion -->
    <div class="action-buttons">
        <button onclick="downloadPDF()" class="btn-pdf">
            &#x2B07; Descargar PDF
        </button>
        <button onclick="window.print()" class="btn-print">
            &#x1F5A8; Imprimir
        </button>
    </div>

    <!-- Contenido de la factura -->
    <div class="invoice-box" id="invoice-content">
        <table>
            <tr class="top">
                <td colspan="2">
                    <table>
                        <tr>
                            <td class="title">EL CLOSET DE <span>NICKY</span></td>
                            <td>
                                <strong>Factura #:</strong> <?php echo htmlspecialchars($pedido['numero_pedido']); ?><br>
                                <strong>Fecha:</strong> <?php echo date('d/m/Y', strtotime($pedido['fecha_pedido'])); ?><br>
                                <strong>Estado:</strong> <?php echo htmlspecialchars($pedido['estado']); ?>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>

            <tr class="information">
                <td colspan="2">
                    <table>
                        <tr>
                            <td>
                                <strong>El Closet de Nicky</strong><br>
                                RUC: 8-NT-123456 D.V. 78<br>
                                Ciudad de Panama, Panama<br>
                                ventas@closetnicky.com
                            </td>
                            <td>
                                <strong>Facturado a:</strong><br>
                                <?php echo htmlspecialchars($pedido['nombre_cliente']); ?><br>
                                <?php echo htmlspecialchars($pedido['telefono']); ?><br>
                                <?php echo htmlspecialchars($pedido['direccion']) . ', ' . htmlspecialchars($pedido['distrito']) . ', ' . htmlspecialchars($pedido['provincia']); ?>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>

            <tr class="heading">
                <td>Metodo de Pago</td>
                <td>Metodo de Envio</td>
            </tr>
            <tr class="details">
                <td><?php echo htmlspecialchars($pedido['metodo_pago']); ?></td>
                <td><?php echo htmlspecialchars($pedido['metodo_envio']); ?></td>
            </tr>
        </table>

        <!-- Artículos Comprados -->
        <table style="width: 100%; border-collapse: collapse; margin-top: 25px; margin-bottom: 20px;">
            <tr class="heading" style="background: #18181b; color: #fff;">
                <td style="padding: 10px; font-weight: bold;">Producto</td>
                <td style="padding: 10px; text-align: center; font-weight: bold;">Talla</td>
                <td style="padding: 10px; text-align: center; font-weight: bold;">Cant.</td>
                <td style="padding: 10px; text-align: right; font-weight: bold;">Precio Unit.</td>
                <td style="padding: 10px; text-align: right; font-weight: bold;">Total</td>
            </tr>
            <?php if (!empty($detalles_factura)): ?>
                <?php foreach ($detalles_factura as $it): 
                    $subtot_it = floatval($it['precio_unitario']) * intval($it['cantidad']);
                ?>
                <tr style="border-bottom: 1px solid #333;">
                    <td style="padding: 10px; color: #fff;"><strong><?php echo htmlspecialchars($it['nombre'] ?? 'Producto'); ?></strong></td>
                    <td style="padding: 10px; text-align: center; color: #ccc;"><?php echo htmlspecialchars($it['talla'] ?? 'Única'); ?></td>
                    <td style="padding: 10px; text-align: center; color: #ccc;"><?php echo intval($it['cantidad']); ?></td>
                    <td style="padding: 10px; text-align: right; color: #ccc;">$<?php echo number_format($it['precio_unitario'], 2); ?></td>
                    <td style="padding: 10px; text-align: right; font-weight: bold; color: #ff007f;">$<?php echo number_format($subtot_it, 2); ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </table>

        <!-- Totales -->
        <table class="totals-table">
            <tr>
                <td>Subtotal:</td>
                <td style="text-align:right">$<?php echo number_format($pedido['subtotal'], 2); ?></td>
            </tr>
            <?php if ($pedido['descuento_cupon'] > 0): ?>
            <tr>
                <td>Descuento (<?php echo htmlspecialchars($pedido['codigo_cupon']); ?>):</td>
                <td style="text-align:right;color:#ff007f">-$<?php echo number_format($pedido['descuento_cupon'], 2); ?></td>
            </tr>
            <?php endif; ?>
            <tr>
                <td>ITBMS (7%):</td>
                <td style="text-align:right">$<?php echo number_format($pedido['impuestos'], 2); ?></td>
            </tr>
            <tr>
                <td>Envio:</td>
                <?php
                $envio = $pedido['total'] - ($pedido['subtotal'] - $pedido['descuento_cupon'] + $pedido['impuestos']);
                ?>
                <td style="text-align:right">$<?php echo number_format($envio, 2); ?></td>
            </tr>
            <tr class="grand">
                <td>Total:</td>
                <td style="text-align:right">$<?php echo number_format($pedido['total'], 2); ?></td>
            </tr>
        </table>

        <!-- Firma + QR -->
        <div class="firma-qr">
            <div>
                <p><strong>Firma Digital Autorizada:</strong></p>
                <div style="font-family:'Brush Script MT',cursive; font-size:24px; color:#121212; border-bottom:1px solid #121212; width:200px; text-align:center;">Nicky M.</div>
            </div>
            <div style="text-align: center;">
                <img src="<?php echo $qr_url; ?>" alt="QR Code" width="100" height="100" crossorigin="anonymous" style="display:block; margin:0 auto;">
                <span style="font-size:9px; color:#555; display:block; margin-top:4px; font-weight:600; text-transform:uppercase; letter-spacing:0.5px;">📱 Escanea con tu celular para rastrear tu orden</span>
            </div>
        </div>

        <div class="invoice-footer">
            <p>Gracias por tu compra! Conserva este recibo para cualquier reclamo o devolucion (valido por 15 dias).<br>
            Las devoluciones aplican unicamente en mercancia no utilizada y con etiquetas.</p>
        </div>
    </div>

    <script>
    async function downloadPDF() {
        const { jsPDF } = window.jspdf;
        const overlay = document.getElementById('loadingOverlay');
        overlay.style.display = 'flex';

        try {
            const element = document.getElementById('invoice-content');

            const canvas = await html2canvas(element, {
                scale: 2,
                useCORS: true,
                allowTaint: false,
                backgroundColor: '#ffffff',
                logging: false,
                imageTimeout: 8000
            });

            const imgData    = canvas.toDataURL('image/png');
            const pdf        = new jsPDF({ orientation: 'portrait', unit: 'mm', format: 'a4' });
            const pdfWidth   = pdf.internal.pageSize.getWidth();
            const pdfHeight  = pdf.internal.pageSize.getHeight();
            const ratio      = canvas.height / canvas.width;
            const imgWidth   = pdfWidth;
            const imgHeight  = pdfWidth * ratio;

            let heightLeft = imgHeight;
            let position   = 0;

            pdf.addImage(imgData, 'PNG', 0, position, imgWidth, imgHeight);
            heightLeft -= pdfHeight;

            while (heightLeft > 0) {
                position = heightLeft - imgHeight;
                pdf.addPage();
                pdf.addImage(imgData, 'PNG', 0, position, imgWidth, imgHeight);
                heightLeft -= pdfHeight;
            }

            pdf.save('Factura-<?php echo $numero_pedido_js; ?>.pdf');

        } catch (err) {
            console.error('Error generando PDF:', err);
            alert('No se pudo generar el PDF automaticamente.\nPor favor usa el boton "Imprimir" y elige "Guardar como PDF" en el dialogo de impresion.');
        } finally {
            overlay.style.display = 'none';
        }
    }
    </script>
</body>
</html>
