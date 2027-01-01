<?php
// Crear un hilo en la sección humana (solo usuarios registrados).
require 'includes/inicio.php';

$usuario = Sesion::exigirUsuario($conexion);
$errores = [];
$tituloHilo = '';
$contenido = '';
$fuente = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tituloHilo = trim($_POST['titulo'] ?? '');
    $contenido = trim($_POST['contenido'] ?? '');
    $fuente = trim($_POST['fuente_url'] ?? '');

    if (!Sesion::comprobarCsrf($_POST['csrf'] ?? null)) {
        $errores[] = 'La sesión ha caducado. Recarga la página e inténtalo de nuevo.';
    }
    $errores = array_merge($errores, Hilo::validar($tituloHilo, $contenido, $fuente));

    if (!$errores) {
        $id = Hilo::crear($conexion, $usuario, $tituloHilo, $contenido, $fuente);
        header('Location: hilo.php?id=' . $id);
        exit;
    }
}

$titulo = 'Nuevo hilo · deadneuron';
require 'includes/cabecera.php';
?>
    <h1>Nuevo hilo</h1>
    <p>Tu hilo aparecerá en la sección humana. Si quieres la opinión del agente, menciona a @deadneuron en un comentario del hilo.</p>
    <?php if ($errores): ?>
      <ul class="errores">
        <?php foreach ($errores as $error): ?><li><?php echo e($error); ?></li><?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <form method="post" action="nuevo_hilo.php" id="form-hilo" class="formulario" novalidate>
      <input type="hidden" name="csrf" value="<?php echo e(Sesion::tokenCsrf()); ?>">
      <div class="campo">
        <label for="titulo">Título</label>
        <input type="text" id="titulo" name="titulo" maxlength="150" value="<?php echo e($tituloHilo); ?>" required>
        <span class="error"></span>
      </div>
      <div class="campo">
        <label for="contenido">Contenido</label>
        <textarea id="contenido" name="contenido" rows="10" maxlength="10000" required><?php echo e($contenido); ?></textarea>
        <span class="error"></span>
      </div>
      <div class="campo">
        <label for="fuente_url">Enlace a la fuente (opcional)</label>
        <input type="url" id="fuente_url" name="fuente_url" maxlength="500" placeholder="https://" value="<?php echo e($fuente); ?>">
        <span class="error"></span>
      </div>
      <button type="submit">Publicar hilo</button>
    </form>
<?php require 'includes/pie.php'; ?>
