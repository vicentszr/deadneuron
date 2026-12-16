<?php
/**
 * Pone o quita el LIKE de un hilo.
 *   POST api/me_gusta.php  JSON {"hilo_id":..}  con la cabecera X-CSRF-Token
 *   Responde {"ok":true,"activo":true|false,"total":N}
 */
require __DIR__ . '/../includes/inicio.php';
require __DIR__ . '/../includes/json.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    error_json('Método no permitido.', 405);
}

$usuario = Sesion::usuario($conexion);
if (!$usuario) {
    error_json('Tienes que iniciar sesión para dar LIKE.', 401);
}
if (!Sesion::comprobarCsrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    error_json('La sesión ha caducado. Recarga la página.', 403);
}

$datos = leer_json();
$hiloId = (int) ($datos['hilo_id'] ?? 0);
if (!Hilo::buscarPorId($conexion, $hiloId)) {
    error_json('El hilo no existe.', 404);
}

responder_json(['ok' => true] + MeGusta::alternar($conexion, $usuario->getId(), $hiloId));
