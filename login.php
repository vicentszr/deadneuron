<?php
session_start();
require 'conexion.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $consulta = mysqli_prepare($conexion, 'SELECT id, nombre, password_hash FROM usuarios WHERE email = ?');
    mysqli_stmt_bind_param($consulta, 's', $email);
    mysqli_stmt_execute($consulta);
    $resultado = mysqli_stmt_get_result($consulta);
    $usuario = mysqli_fetch_assoc($resultado);
    mysqli_stmt_close($consulta);

    // password_verify compara la contraseña escrita con el hash guardado.
    // El mensaje de error es el mismo si falla el correo o la contraseña:
    // así nadie puede averiguar qué correos están registrados.
    if ($usuario && password_verify($password, $usuario['password_hash'])) {
        // Nuevo id de sesión al iniciar sesión, contra la fijación de sesión.
        session_regenerate_id(true);
        $_SESSION['usuario_id'] = $usuario['id'];
        $_SESSION['usuario_nombre'] = $usuario['nombre'];
        header('Location: index.php');
        exit;
    }
    $error = 'Correo o contraseña incorrectos.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Entrar en Deadneuron</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <header class="cabecera">
    <h1>deadneuron</h1>
    <nav>
      <ul>
        <li><a href="index.php#inicio">Inicio</a></li>
        <li><a href="index.php#entradas">Entradas</a></li>
        <li><a href="index.php#sobre">Sobre el blog</a></li>
        <li><a href="registro.html">Registro</a></li>
        <li><a href="login.php">Entrar</a></li>
      </ul>
    </nav>
  </header>
  <main>
    <h2>Entrar</h2>
    <form method="post" action="login.php">
      <div class="campo">
        <label for="email">Correo electrónico</label>
        <input type="email" id="email" name="email" required>
      </div>
      <div class="campo">
        <label for="password">Contraseña</label>
        <input type="password" id="password" name="password" required>
      </div>
      <?php if ($error): ?>
        <p class="error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
      <?php endif; ?>
      <button type="submit">Entrar</button>
    </form>
    <p>¿No tienes cuenta? <a href="registro.html">Regístrate</a></p>
  </main>
  <footer id="contacto">
    <p>Vicente Sánchez Reza · Universidad Alfonso X el Sabio</p>
  </footer>
</body>
</html>
