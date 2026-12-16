<?php
// Borra un hilo o un comentario. Solo su autor o un administrador.
require 'includes/inicio.php';

$usuario = Sesion::exigirUsuario($conexion);
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Sesion::comprobarCsrf($_POST['csrf'] ?? null)) {
    header('Location: index.php');
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
$destino = 'index.php';

if (($_POST['tipo'] ?? '') === 'hilo') {
    $hilo = Hilo::buscarPorId($conexion, $id);
    if ($hilo && $usuario->puedeModerar($hilo->getUsuarioId())) {
        $hilo->eliminar($conexion);
    }
} elseif (($_POST['tipo'] ?? '') === 'comentario') {
    $comentario = Comentario::buscarPorId($conexion, $id);
    if ($comentario && $usuario->puedeModerar($comentario->getUsuarioId())) {
        $comentario->eliminar($conexion);
        $destino = 'hilo.php?id=' . $comentario->getHiloId() . '#comentarios';
    }
}

// Si se borra desde el panel de administración, se vuelve allí.
if (($_POST['volver'] ?? '') === 'admin' && $usuario->esAdmin()) {
    $destino = 'admin.php';
}
header('Location: ' . $destino);
exit;
