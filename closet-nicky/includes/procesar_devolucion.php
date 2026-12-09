<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['usuario_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../public/login.html");
    exit;
}

$usuario_id = intval($_SESSION['usuario_id']);
$pedido_id = intval($_POST['pedido_id'] ?? 0);
$motivo = mysqli_real_escape_string($conexion, $_POST['motivo']);
$descripcion = mysqli_real_escape_string($conexion, $_POST['descripcion']);

// Verify ownership of the order con Prepared Statements
$stmt_v = mysqli_prepare($conexion, "SELECT id FROM pedidos WHERE id = ? AND usuario_id = ?");
mysqli_stmt_bind_param($stmt_v, "ii", $pedido_id, $usuario_id);
mysqli_stmt_execute($stmt_v);
$verify_res = mysqli_stmt_get_result($stmt_v);

if (mysqli_num_rows($verify_res) == 0) {
    mysqli_stmt_close($stmt_v);
    echo "<script>alert('Error: Pedido no válido.'); window.location.href='../public/historial.php';</script>";
    exit;
}
mysqli_stmt_close($stmt_v);

// Handle file upload
$foto = null;
if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = '../public/img/devoluciones/';
    $file_ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
    
    $allowed_exts = ['jpg', 'jpeg', 'png'];
    if (in_array($file_ext, $allowed_exts)) {
        $new_filename = uniqid('dev_', true) . '.' . $file_ext;
        $dest_path = $upload_dir . $new_filename;
        
        if (move_uploaded_file($_FILES['foto']['tmp_name'], $dest_path)) {
            $foto = 'img/devoluciones/' . $new_filename;
        }
    }
}

if (!$foto) {
    echo "<script>alert('Error al subir la imagen. Asegúrate de que sea JPG o PNG.'); window.history.back();</script>";
    exit;
}

$stmt_ins = mysqli_prepare($conexion, "INSERT INTO devoluciones (pedido_id, usuario_id, motivo, descripcion, foto, estado) VALUES (?, ?, ?, ?, ?, 'Pendiente')");
mysqli_stmt_bind_param($stmt_ins, "iisss", $pedido_id, $usuario_id, $motivo, $descripcion, $foto);
$exito = mysqli_stmt_execute($stmt_ins);
mysqli_stmt_close($stmt_ins);

if ($exito) {
    echo "<script>alert('Tu solicitud de devolución ha sido enviada exitosamente. Nuestro equipo la revisará y te contactará pronto.'); window.location.href='../public/historial.php';</script>";
} else {
    echo "<script>alert('Ocurrió un error al procesar tu solicitud.'); window.history.back();</script>";
}
?>
