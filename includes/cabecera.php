<?php
// Cabecera común. Antes de incluirla, la página define $titulo.
$usuarioActual = Sesion::usuario($conexion);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf" content="<?php echo e(Sesion::tokenCsrf()); ?>">
  <title><?php echo e($titulo ?? 'deadneuron'); ?></title>
  <link rel="icon" href="favicon.svg" type="image/svg+xml">
  <link rel="stylesheet" href="style.css">
  <script>document.documentElement.classList.add('js');</script>
  <script src="script.js" defer></script>
</head>
<body>
  <header class="cabecera">
    <a class="logo" href="index.php">deadneuron</a>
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
    <button id="tema" type="button">Modo claro</button>
  </header>
  <main>
