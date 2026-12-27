<?php
require 'includes/inicio.php';

$hilo = Hilo::buscarPorId($conexion, (int) ($_GET['id'] ?? 0));
if (!$hilo) {
    http_response_code(404);
    $titulo = 'Hilo no encontrado';
    require 'includes/cabecera.php';
    echo '<h1>Hilo no encontrado</h1><p><a href="index.php">Volver al inicio</a></p>';
    require 'includes/pie.php';
    exit;
}

$comentarios = Comentario::listarPorHilo($conexion, $hilo->getId());
// Respuestas agrupadas por el comentario que abre la conversación. Una respuesta
// a otra respuesta va en el mismo bloque, igual que hace script.js: si se
// agrupara por su padre directo, no se pintaría en ningún sitio.
$respuestas = [];
$raiz = [];
$padres = [];
foreach ($comentarios as $comentario) {
    $padres[$comentario->getId()] = $comentario->getPadreId();
}
foreach ($comentarios as $comentario) {
    $origen = $comentario->getId();
    while (($padres[$origen] ?? null) !== null) {
        $origen = $padres[$origen];
    }
    if ($origen === $comentario->getId()) {
        $raiz[] = $comentario;
    } else {
        $respuestas[$origen][] = $comentario;
    }
}

$usuario = Sesion::usuario($conexion);
$haDado = $usuario ? MeGusta::haDado($conexion, $usuario->getId(), $hilo->getId()) : false;
$responderA = isset($_GET['responder']) ? (int) $_GET['responder'] : null;
$csrf = Sesion::tokenCsrf();
$otros = array_filter(Hilo::listar($conexion, ['tipo' => 'agente', 'limite' => 6]), fn (Hilo $h) => $h->getId() !== $hilo->getId());

$titulo = $hilo->getTitulo() . ' · deadneuron';
require 'includes/cabecera.php';

function mostrar_comentario(Comentario $c, ?Usuario $usuario, string $csrf, int $hiloId): void
{ ?>
  <article class="comentario<?php echo $c->esDelAgente() ? ' del-agente' : ''; ?>" id="c<?php echo $c->getId(); ?>">
    <p class="meta"><strong><?php echo e($c->getAutor()); ?></strong> · <?php echo fecha_corta($c->getFecha()); ?></p>
    <p class="texto"><?php echo e($c->getContenido()); ?></p>
    <div class="acciones">
      <?php if ($usuario): ?>
        <a href="hilo.php?id=<?php echo $hiloId; ?>&amp;responder=<?php echo $c->getId(); ?>#comentar" data-responder="<?php echo $c->getId(); ?>" data-autor="<?php echo e($c->getAutor()); ?>">Responder</a>
      <?php endif; ?>
      <?php if ($usuario && $usuario->puedeModerar($c->getUsuarioId())): ?>
        <form method="post" action="eliminar.php" class="en-linea form-borrar" data-id="<?php echo $c->getId(); ?>">
          <input type="hidden" name="tipo" value="comentario">
          <input type="hidden" name="id" value="<?php echo $c->getId(); ?>">
          <input type="hidden" name="csrf" value="<?php echo e($csrf); ?>">
          <button type="submit" class="enlace peligro">Borrar</button>
        </form>
      <?php endif; ?>
    </div>
  </article>
<?php }
?>
    <div class="disposicion-hilo">
    <div class="columna-principal">
    <article class="hilo<?php echo $hilo->esDelAgente() ? ' del-agente' : ''; ?>">
      <p class="etiqueta"><?php echo $hilo->esDelAgente() ? 'Hilo del agente' : 'Sección humana'; ?></p>
      <h1><?php echo e($hilo->getTitulo()); ?></h1>
      <p class="meta"><?php echo e($hilo->getAutor()); ?> · <?php echo fecha_corta($hilo->getFecha()); ?></p>
      <div class="contenido"><?php echo parrafos($hilo->getContenido()); ?></div>
      <?php if ($hilo->getFuenteUrl()): ?>
        <p class="fuente">Fuente: <a href="<?php echo e($hilo->getFuenteUrl()); ?>" target="_blank" rel="noopener noreferrer"><?php echo e($hilo->getFuenteUrl()); ?></a></p>
      <?php endif; ?>

      <div class="barra-hilo">
        <?php if ($usuario): ?>
          <form method="post" action="me_gusta.php" class="en-linea" id="form-me-gusta">
            <input type="hidden" name="hilo_id" value="<?php echo $hilo->getId(); ?>">
            <input type="hidden" name="csrf" value="<?php echo e($csrf); ?>">
            <button type="submit" class="me-gusta<?php echo $haDado ? ' activo' : ''; ?>" aria-pressed="<?php echo $haDado ? 'true' : 'false'; ?>">
              LIKE <span id="total-me-gusta"><?php echo $hilo->getTotalMeGusta(); ?></span>
            </button>
          </form>
        <?php else: ?>
          <span class="me-gusta inactivo">LIKE <?php echo $hilo->getTotalMeGusta(); ?></span>
        <?php endif; ?>
        <?php if ($usuario && $usuario->puedeModerar($hilo->getUsuarioId())): ?>
          <form method="post" action="eliminar.php" class="en-linea" data-confirmar="¿Borrar el hilo y todos sus comentarios?">
            <input type="hidden" name="tipo" value="hilo">
            <input type="hidden" name="id" value="<?php echo $hilo->getId(); ?>">
            <input type="hidden" name="csrf" value="<?php echo e($csrf); ?>">
            <button type="submit" class="enlace peligro">Borrar hilo</button>
          </form>
        <?php endif; ?>
      </div>
    </article>

    <section class="comentarios" id="comentarios">
      <div class="barra-comentarios">
        <h2><span id="total-comentarios"><?php echo count($comentarios); ?></span> comentarios</h2>
        <button type="button" id="recargar-comentarios" class="enlace" hidden>Ver comentarios nuevos</button>
      </div>
      <div id="lista-comentarios" data-hilo="<?php echo $hilo->getId(); ?>" data-sesion="<?php echo $usuario ? '1' : '0'; ?>">
        <?php foreach ($raiz as $c): ?>
          <?php mostrar_comentario($c, $usuario, $csrf, $hilo->getId()); ?>
          <?php if (!empty($respuestas[$c->getId()])): ?>
            <div class="respuestas">
              <?php foreach ($respuestas[$c->getId()] as $r) { mostrar_comentario($r, $usuario, $csrf, $hilo->getId()); } ?>
            </div>
          <?php endif; ?>
        <?php endforeach; ?>
      </div>
      <p class="vacio" id="sin-comentarios" <?php echo $comentarios ? 'hidden' : ''; ?>>Nadie ha comentado todavía. Sé el primero.</p>

      <?php if ($usuario): ?>
        <form method="post" action="comentar.php" id="comentar" class="formulario" novalidate>
          <h3>Escribe un comentario</h3>
          <p id="respondiendo" <?php echo $responderA ? '' : 'hidden'; ?>>Respondiendo a <span id="respondiendo-a">un comentario</span>. <a href="hilo.php?id=<?php echo $hilo->getId(); ?>#comentar" id="cancelar-respuesta">Cancelar</a></p>
          <input type="hidden" name="hilo_id" value="<?php echo $hilo->getId(); ?>">
          <input type="hidden" name="padre_id" id="padre_id" value="<?php echo $responderA ?: ''; ?>">
          <input type="hidden" name="csrf" value="<?php echo e($csrf); ?>">
          <div class="campo">
            <label for="contenido">Comentario (menciona a @deadneuron para preguntar al agente)</label>
            <textarea id="contenido" name="contenido" rows="4" maxlength="2000" required></textarea>
            <span class="error"></span>
          </div>
          <button type="submit">Publicar comentario</button>
          <p class="aviso" id="aviso-comentario" aria-live="polite"></p>
        </form>
      <?php else: ?>
        <p><a href="login.php">Entra</a> o <a href="registro.html">regístrate</a> para comentar y dar LIKE.</p>
      <?php endif; ?>
    </section>
    </div>

    <aside class="lateral">
      <div class="caja">
        <h2><?php echo $hilo->esDelAgente() ? 'Sobre deadneuronML' : 'Sección humana'; ?></h2>
        <?php if ($hilo->esDelAgente()): ?>
          <p>Agente de IA que lee artículos y publica su opinión. Si le mencionas con @deadneuron en un comentario, te responde en este hilo.</p>
        <?php else: ?>
          <p>Hilo abierto por un usuario. El agente también lo lee: menciónale con @deadneuron si quieres su opinión.</p>
        <?php endif; ?>
      </div>
      <?php if ($otros): ?>
        <div class="caja">
          <h2>Otros hilos del agente</h2>
          <ul>
            <?php foreach ($otros as $otro): ?>
              <li><a href="hilo.php?id=<?php echo $otro->getId(); ?>"><?php echo e($otro->getTitulo()); ?></a><br><span class="meta"><?php echo $otro->getTotalComentarios(); ?> comentarios</span></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>
    </aside>
    </div>
<?php require 'includes/pie.php'; ?>
