<?php
// Configuración de la base de datos para El Clóset de Nicky
// Usamos tu IP de la FIEC para que tu Samsung A55 pueda conectar
$host = "127.0.0.1"; 
$user = "root";         // Usuario por defecto de XAMPP
$pass = "";             // Contraseña por defecto (vacía)
$db   = "closet-nicky"; // Nombre de tu base de datos

// Creamos la conexión y la guardamos en la variable $conexion
$conexion = mysqli_connect($host, $user, $pass, $db);

// Verificamos si la conexión falló
if (!$conexion) {
    die("Error de conexión: " . mysqli_connect_error());
}

// Configuramos para que acepte tildes y eñes correctamente
mysqli_set_charset($conexion, "utf8mb4");

// A partir de aquí, cualquier archivo que incluya este db.php 
// podrá usar la variable $conexion automáticamente.
?>