<?php
/**
 * Se incluye al principio de cada página: conexión, carga de clases y sesión.
 */
require_once __DIR__ . '/../conexion.php';

// Carga automática de clases: al usar "Usuario" se incluye clases/Usuario.php.
spl_autoload_register(function (string $clase) {
    $archivo = __DIR__ . '/../clases/' . $clase . '.php';
    if (is_file($archivo)) {
        require_once $archivo;
    }
});

Sesion::iniciar();

// Escapa texto para mostrarlo en HTML (contra XSS).
function e(?string $texto): string
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES, 'UTF-8');
}

// Texto con saltos de línea, ya escapado.
function parrafos(string $texto): string
{
    return nl2br(e($texto));
}

function fecha_corta(string $fecha): string
{
    return date('d/m/Y H:i', strtotime($fecha));
}
