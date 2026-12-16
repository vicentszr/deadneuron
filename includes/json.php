<?php
/**
 * Utilidades para los endpoints que hablan JSON.
 */

// Envía $datos como JSON con el código HTTP indicado y termina.
function responder_json($datos, int $codigo = 200): void
{
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function error_json(string $mensaje, int $codigo): void
{
    responder_json(['ok' => false, 'error' => $mensaje], $codigo);
}

// Lee el cuerpo de la petición como JSON. Si no es JSON válido, error 400.
function leer_json(): array
{
    $datos = json_decode(file_get_contents('php://input'), true);
    if (!is_array($datos)) {
        error_json('El cuerpo de la petición debe ser JSON.', 400);
    }
    return $datos;
}
