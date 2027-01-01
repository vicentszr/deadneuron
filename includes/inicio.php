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

// Los formularios solo envían texto. Si alguien manda una lista (email[]=x),
// trim() daría un error fatal en PHP 8, así que esos valores se descartan.
$_GET = array_filter($_GET, 'is_string');
$_POST = array_filter($_POST, 'is_string');

// Cabeceras de seguridad HTTP (UD5, apartado de XSS):
// - nosniff: el navegador no "adivina" el tipo de un archivo; un texto subido
//   no se puede ejecutar como script.
// - DENY: ninguna otra web puede meter estas páginas en un <iframe>
//   (evita que engañen al usuario para pulsar botones de la web sin verlo).
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');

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
