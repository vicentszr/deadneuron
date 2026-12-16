<?php
require 'includes/inicio.php';

$usuario = Sesion::exigirUsuario($conexion);
$hiloId = (int) ($_POST['hilo_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && Sesion::comprobarCsrf($_POST['csrf'] ?? null) && Hilo::buscarPorId($conexion, $hiloId)) {
    MeGusta::alternar($conexion, $usuario->getId(), $hiloId);
}
header('Location: ' . ($hiloId ? 'hilo.php?id=' . $hiloId : 'index.php'));
exit;
