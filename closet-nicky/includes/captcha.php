<?php
session_start();

// Generar dos números aleatorios
$num1 = rand(1, 9);
$num2 = rand(1, 9);

// Guardar la respuesta en la sesión
$_SESSION['captcha_respuesta'] = $num1 + $num2;

// Generar una imagen SVG con el reto matemático
header('Content-Type: image/svg+xml');

$svg = '<?xml version="1.0" encoding="UTF-8"?>
<svg width="120" height="40" xmlns="http://www.w3.org/2000/svg">
    <rect width="100%" height="100%" fill="#f3f4f6" rx="5" />
    <text x="50%" y="50%" font-family="Arial, sans-serif" font-size="20" font-weight="bold" fill="#1f2937" dominant-baseline="middle" text-anchor="middle">
        ' . $num1 . ' + ' . $num2 . ' = ?
    </text>
    <!-- Ruido para despistar bots simples -->
    <line x1="0" y1="' . rand(5, 35) . '" x2="120" y2="' . rand(5, 35) . '" stroke="#ec4899" stroke-width="2" opacity="0.5"/>
    <line x1="0" y1="' . rand(5, 35) . '" x2="120" y2="' . rand(5, 35) . '" stroke="#8b5cf6" stroke-width="2" opacity="0.5"/>
</svg>';

echo $svg;
?>
