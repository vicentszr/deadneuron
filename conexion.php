<?php
$servidor = 'localhost';
$usuario  = 'root';
$clave    = '';
$base     = 'deadneuron';

// Desde PHP 8.1, mysqli lanza una excepción si falla (antes devolvía false).
// El detalle va al registro del servidor; al visitante, un mensaje sin datos internos.
try {
    $conexion = mysqli_connect($servidor, $usuario, $clave, $base);
} catch (mysqli_sql_exception $error) {
    error_log('Error de conexión: ' . $error->getMessage());
    http_response_code(503);
    die('No se ha podido conectar con la base de datos. ¿Está MySQL arrancado e importado deadneuron.sql?');
}

mysqli_set_charset($conexion, 'utf8mb4');