<?php
/**
 * Lista de hilos en JSON (pública, solo lectura).
 *   GET api/hilos.php?q=texto&tipo=agente|humano&limite=20
 */
require __DIR__ . '/../includes/inicio.php';
require __DIR__ . '/../includes/json.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    error_json('Método no permitido.', 405);
}

$q = trim((string) ($_GET['q'] ?? ''));
if (mb_strlen($q) > 100) {
    error_json('La búsqueda es demasiado larga.', 400);
}

$hilos = Hilo::listar($conexion, [
    'q' => $q,
    'tipo' => $_GET['tipo'] ?? '',
    'limite' => (int) ($_GET['limite'] ?? 20),
]);

responder_json([
    'ok' => true,
    'total' => count($hilos),
    'hilos' => array_map(fn (Hilo $hilo) => $hilo->toArray(), $hilos),
]);
