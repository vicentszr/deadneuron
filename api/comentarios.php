<?php
/**
 * Comentarios de un hilo en JSON.
 *   GET  api/comentarios.php?hilo=ID         lista (pública)
 *   POST api/comentarios.php  JSON {"hilo_id":..,"contenido":..,"padre_id":..}
 *        Requiere sesión iniciada y la cabecera X-CSRF-Token.
 *   POST api/comentarios.php  JSON {"accion":"borrar","id":..}  (autor o admin)
 */
require __DIR__ . '/../includes/inicio.php';
require __DIR__ . '/../includes/json.php';

$usuario = Sesion::usuario($conexion);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $hilo = Hilo::buscarPorId($conexion, (int) ($_GET['hilo'] ?? 0));
    if (!$hilo) {
        error_json('El hilo no existe.', 404);
    }
    $comentarios = Comentario::listarPorHilo($conexion, $hilo->getId());
    responder_json([
        'ok' => true,
        'total' => count($comentarios),
        'comentarios' => array_map(fn (Comentario $c) => $c->toArray($usuario), $comentarios),
    ]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: GET, POST');
    error_json('Método no permitido.', 405);
}

if (!$usuario) {
    error_json('Tienes que iniciar sesión.', 401);
}
if (!Sesion::comprobarCsrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    error_json('La sesión ha caducado. Recarga la página.', 403);
}

$datos = leer_json();

if (($datos['accion'] ?? '') === 'borrar') {
    $comentario = Comentario::buscarPorId($conexion, (int) ($datos['id'] ?? 0));
    if (!$comentario) {
        error_json('El comentario no existe.', 404);
    }
    if (!$usuario->puedeModerar($comentario->getUsuarioId())) {
        error_json('No puedes borrar este comentario.', 403);
    }
    $comentario->eliminar($conexion);
    responder_json(['ok' => true, 'total' => count(Comentario::listarPorHilo($conexion, $comentario->getHiloId()))]);
}

$hiloId = (int) ($datos['hilo_id'] ?? 0);
$contenido = trim((string) ($datos['contenido'] ?? ''));
$padreId = !empty($datos['padre_id']) ? (int) $datos['padre_id'] : null;

if (!Hilo::buscarPorId($conexion, $hiloId)) {
    error_json('El hilo no existe.', 404);
}
$errores = Comentario::validar($contenido);
if ($errores) {
    responder_json(['ok' => false, 'error' => $errores[0]], 422);
}

$id = Comentario::crear($conexion, $usuario, $hiloId, $contenido, $padreId);
responder_json(['ok' => true, 'comentario' => Comentario::buscarPorId($conexion, $id)->toArray($usuario)], 201);
