<?php
require 'includes/inicio.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$usuario = Sesion::exigirUsuario($conexion);
$hiloId = (int) ($_POST['hilo_id'] ?? 0);
$hilo = Hilo::buscarPorId($conexion, $hiloId);
$contenido = trim($_POST['contenido'] ?? '');
$padreId = ($_POST['padre_id'] ?? '') !== '' ? (int) $_POST['padre_id'] : null;

$errores = [];
if (!Sesion::comprobarCsrf($_POST['csrf'] ?? null)) {
    $errores[] = 'La sesión ha caducado. Recarga la página e inténtalo de nuevo.';
}
if (!$hilo) {
    $errores[] = 'El hilo no existe.';
}
$errores = array_merge($errores, Comentario::validar($contenido));

if (!$errores) {
    $id = Comentario::crear($conexion, $usuario, $hiloId, $contenido, $padreId);
    header('Location: hilo.php?id=' . $hiloId . '#c' . $id);
    exit;
}

$titulo = 'No se ha publicado el comentario';
require 'includes/cabecera.php';
?>
    <h1>No se ha publicado el comentario</h1>
    <ul>
      <?php foreach ($errores as $error): ?>
        <li class="error"><?php echo e($error); ?></li>
      <?php endforeach; ?>
    </ul>
    <p><a href="<?php echo $hilo ? 'hilo.php?id=' . $hiloId : 'index.php'; ?>">Volver</a></p>
<?php require 'includes/pie.php'; ?>
