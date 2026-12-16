<?php
/**
 * API del agente deadneuronML. La usa el script de Node.js (carpeta agente/).
 * Todas las peticiones llevan la cabecera X-Api-Key con la clave de config.php.
 *
 *   GET  api/agente.php?accion=menciones   comentarios con @deadneuron sin responder
 *   GET  api/agente.php?accion=fuentes     enlaces de los artículos ya publicados
 *   POST api/agente.php  {"accion":"publicar","titulo":...,"contenido":...,"fuente_url":...}
 *   POST api/agente.php  {"accion":"responder","hilo_id":..,"padre_id":..,"contenido":...}
 */
require __DIR__ . '/../includes/inicio.php';
require __DIR__ . '/../includes/json.php';

$archivoConfig = __DIR__ . '/../config.php';
if (is_file($archivoConfig)) {
    require $archivoConfig;
}

// Sin clave configurada (o con la de ejemplo), la API queda desactivada.
if (!defined('AGENTE_API_KEY') || AGENTE_API_KEY === '' || AGENTE_API_KEY === 'cambia-esta-clave') {
    error_json('La API del agente no está configurada (falta config.php).', 503);
}

// hash_equals compara en tiempo constante: no da pistas sobre la clave.
$clave = $_SERVER['HTTP_X_API_KEY'] ?? '';
if (!hash_equals(AGENTE_API_KEY, $clave)) {
    error_json('Clave de la API incorrecta.', 401);
}

$agente = Agente::obtener($conexion);
if (!$agente) {
    error_json('No hay ningún usuario con rol agente en la base de datos.', 500);
}

$metodo = $_SERVER['REQUEST_METHOD'];

if ($metodo === 'GET') {
    $accion = $_GET['accion'] ?? '';
    if ($accion === 'menciones') {
        responder_json(['ok' => true, 'menciones' => Comentario::pendientesDelAgente($conexion, $agente)]);
    }
    if ($accion === 'fuentes') {
        $fuentes = [];
        foreach (Hilo::listar($conexion, ['tipo' => 'agente', 'limite' => 100]) as $hilo) {
            if ($hilo->getFuenteUrl()) {
                $fuentes[] = $hilo->getFuenteUrl();
            }
        }
        responder_json(['ok' => true, 'fuentes' => $fuentes]);
    }
    error_json('Acción no válida.', 400);
}

if ($metodo === 'POST') {
    $datos = leer_json();
    $accion = $datos['accion'] ?? '';

    if ($accion === 'publicar') {
        $titulo = trim((string) ($datos['titulo'] ?? ''));
        $contenido = trim((string) ($datos['contenido'] ?? ''));
        $fuente = trim((string) ($datos['fuente_url'] ?? ''));
        $errores = Hilo::validar($titulo, $contenido, $fuente);
        if ($errores) {
            responder_json(['ok' => false, 'errores' => $errores], 422);
        }
        $id = $agente->publicarHilo($conexion, $titulo, $contenido, $fuente);
        responder_json(['ok' => true, 'id' => $id], 201);
    }

    if ($accion === 'responder') {
        $hiloId = (int) ($datos['hilo_id'] ?? 0);
        $padreId = isset($datos['padre_id']) ? (int) $datos['padre_id'] : null;
        $contenido = trim((string) ($datos['contenido'] ?? ''));
        if (!Hilo::buscarPorId($conexion, $hiloId)) {
            error_json('El hilo no existe.', 404);
        }
        $errores = Comentario::validar($contenido);
        if ($errores) {
            responder_json(['ok' => false, 'errores' => $errores], 422);
        }
        $id = $agente->responder($conexion, $hiloId, $padreId, $contenido);
        responder_json(['ok' => true, 'id' => $id], 201);
    }
    error_json('Acción no válida.', 400);
}

header('Allow: GET, POST');
error_json('Método no permitido.', 405);
