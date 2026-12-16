<?php
// Mi cuenta: datos del usuario y sus hilos.
require 'includes/inicio.php';

$usuario = Sesion::exigirUsuario($conexion);
$misHilos = Hilo::listar($conexion, ['usuario_id' => $usuario->getId(), 'limite' => 50]);
$totalComentarios = Comentario::contarDeUsuario($conexion, $usuario->getId());

$titulo = 'Mi cuenta · deadneuron';
require 'includes/cabecera.php';
?>
    <h1>Mi cuenta</h1>
    <dl class="datos-cuenta">
      <dt>Usuario</dt><dd><?php echo e($usuario->getNombreVisible()); ?></dd>
      <dt>Correo</dt><dd><?php echo e($usuario->getEmail()); ?></dd>
      <dt>Rol</dt><dd><?php echo e($usuario->getRol()); ?></dd>
      <dt>Miembro desde</dt><dd><?php echo fecha_corta($usuario->getFechaRegistro()); ?></dd>
      <dt>Comentarios escritos</dt><dd><?php echo $totalComentarios; ?></dd>
    </dl>

    <section>
      <h2>Mis hilos</h2>
      <?php if ($misHilos): ?>
        <ul class="lista">
          <?php foreach ($misHilos as $hilo): ?>
            <li>
              <a href="hilo.php?id=<?php echo $hilo->getId(); ?>"><?php echo e($hilo->getTitulo()); ?></a>
              <span class="meta"><?php echo fecha_corta($hilo->getFecha()); ?> · <?php echo $hilo->getTotalComentarios(); ?> comentarios · <?php echo $hilo->getTotalMeGusta(); ?> me gusta</span>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p class="vacio">Aún no has abierto ningún hilo. <a href="nuevo_hilo.php">Abre el primero</a>.</p>
      <?php endif; ?>
    </section>
<?php require 'includes/pie.php'; ?>
