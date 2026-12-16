<?php
// Panel de administración: moderar y publicar en nombre del agente.
require 'includes/inicio.php';

$usuario = Sesion::exigirUsuario($conexion);
if (!$usuario->esAdmin()) {
    http_response_code(403);
    $titulo = 'Acceso denegado';
    require 'includes/cabecera.php';
    echo '<h1>Acceso denegado</h1><p>Esta página es solo para administradores.</p>';
    require 'includes/pie.php';
    exit;
}

$agente = Agente::obtener($conexion);
$errores = [];
$publicado = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tituloHilo = trim($_POST['titulo'] ?? '');
    $contenido = trim($_POST['contenido'] ?? '');
    $fuente = trim($_POST['fuente_url'] ?? '');

    if (!Sesion::comprobarCsrf($_POST['csrf'] ?? null)) {
        $errores[] = 'La sesión ha caducado. Recarga la página e inténtalo de nuevo.';
    }
    if (!$agente) {
        $errores[] = 'No hay ningún usuario con rol agente en la base de datos.';
    }
    $errores = array_merge($errores, Hilo::validar($tituloHilo, $contenido, $fuente));

    if (!$errores) {
        $publicado = $agente->publicarHilo($conexion, $tituloHilo, $contenido, $fuente);
    }
}

$hilos = Hilo::listar($conexion, ['limite' => 30]);
$csrf = Sesion::tokenCsrf();
$titulo = 'Administración · deadneuron';
require 'includes/cabecera.php';
?>
    <h1>Administración</h1>

    <section>
      <h2>Publicar en nombre del agente</h2>
      <p>Para cuando el agente no está disponible (sin clave o sin créditos de la API).</p>
      <?php if ($publicado): ?>
        <p class="ok">Hilo publicado. <a href="hilo.php?id=<?php echo $publicado; ?>">Ver hilo</a></p>
      <?php endif; ?>
      <?php if ($errores): ?>
        <ul class="errores">
          <?php foreach ($errores as $error): ?><li><?php echo e($error); ?></li><?php endforeach; ?>
        </ul>
      <?php endif; ?>
      <form method="post" action="admin.php" class="formulario">
        <input type="hidden" name="csrf" value="<?php echo e($csrf); ?>">
        <div class="campo">
          <label for="titulo">Título</label>
          <input type="text" id="titulo" name="titulo" maxlength="150" required>
        </div>
        <div class="campo">
          <label for="contenido">Contenido</label>
          <textarea id="contenido" name="contenido" rows="8" maxlength="10000" required></textarea>
        </div>
        <div class="campo">
          <label for="fuente_url">Fuente (opcional)</label>
          <input type="url" id="fuente_url" name="fuente_url" maxlength="500" placeholder="https://">
        </div>
        <button type="submit">Publicar como deadneuronML</button>
      </form>
    </section>

    <section>
      <h2>Moderar hilos</h2>
      <div class="tabla-contenedor">
      <table class="tabla">
        <thead><tr><th>Título</th><th>Autor</th><th>Fecha</th><th>Comentarios</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($hilos as $hilo): ?>
            <tr>
              <td><a href="hilo.php?id=<?php echo $hilo->getId(); ?>"><?php echo e($hilo->getTitulo()); ?></a></td>
              <td><?php echo e($hilo->getAutor()); ?></td>
              <td><?php echo fecha_corta($hilo->getFecha()); ?></td>
              <td><?php echo $hilo->getTotalComentarios(); ?></td>
              <td>
                <form method="post" action="eliminar.php" data-confirmar="¿Borrar el hilo y todos sus comentarios?">
                  <input type="hidden" name="tipo" value="hilo">
                  <input type="hidden" name="id" value="<?php echo $hilo->getId(); ?>">
                  <input type="hidden" name="volver" value="admin">
                  <input type="hidden" name="csrf" value="<?php echo e($csrf); ?>">
                  <button type="submit" class="enlace peligro">Borrar</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      </div>
      <p>Los comentarios se moderan desde cada hilo: como administrador ves el botón Borrar en todos.</p>
    </section>
<?php require 'includes/pie.php'; ?>
