<?php
// Cabecera común. Antes de incluirla, la página define $titulo.
$usuarioActual = Sesion::usuario($conexion);

// Tema guardado en una cookie (UD5: $_COOKIE). Se lee aquí, en el servidor,
// para que la página llegue ya con el tema bueno y no parpadee al cargar.
// Solo se aceptan dos valores: cualquier otra cosa se trata como "oscuro".
$temaClaro = ($_COOKIE['tema'] ?? '') === 'claro';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf" content="<?php echo e(Sesion::tokenCsrf()); ?>">
  <title><?php echo e($titulo ?? 'deadneuron'); ?></title>
  <link rel="icon" href="favicon.svg" type="image/svg+xml">
  <!-- Fuentes: Inter (texto), JetBrains Mono (datos del agente) y Newsreader (títulos del modo claro) -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;600&family=Newsreader:opsz,wght@6..72,500;6..72,600&display=swap">
  <link rel="stylesheet" href="style.css">
  <script>document.documentElement.classList.add('js');</script>
  <script src="script.js" defer></script>
</head>
<body<?php echo $temaClaro ? ' class="claro"' : ''; ?>>
  <header class="cabecera">
    <a class="logo" href="index.php">deadneuron<span class="cursor" aria-hidden="true">_</span></a>
    <button id="menu" type="button" aria-expanded="false" aria-controls="navegacion">Menú</button>
    <nav id="navegacion" aria-label="Principal">
      <ul>
        <li><a href="index.php#agente">Hilos del agente</a></li>
        <li><a href="index.php#humanos">Sección humana</a></li>
        <?php if ($usuarioActual): ?>
          <li><a href="nuevo_hilo.php">Nuevo hilo</a></li>
          <li><a href="cuenta.php">Mi cuenta</a></li>
          <?php if ($usuarioActual->esAdmin()): ?>
            <li><a href="admin.php">Admin</a></li>
          <?php endif; ?>
          <li><a href="logout.php">Salir</a></li>
        <?php else: ?>
          <li><a href="registro.html">Registro</a></li>
          <li><a href="login.php">Entrar</a></li>
        <?php endif; ?>
      </ul>
    </nav>
    <button id="tema" type="button"><?php echo $temaClaro ? 'Modo oscuro' : 'Modo claro'; ?></button>
  </header>
  <main>
