<?php
require 'conexion.php';

// Solo se entra aquí desde el formulario (POST). Si no, de vuelta al formulario.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: registro.html');
    exit;
}

$nombre    = trim($_POST['nombre'] ?? '');
$email     = trim($_POST['email'] ?? '');
$email2    = trim($_POST['email2'] ?? '');
$password  = $_POST['password'] ?? '';
$password2 = $_POST['password2'] ?? '';

$errores = [];

// Mismas comprobaciones que en registro.js. El JavaScript se puede saltar
// (desde las DevTools o con una petición a mano), así que el servidor
// tiene que volver a validar todo.
if (mb_strlen($nombre) < 3 || mb_strlen($nombre) > 50) {
    $errores[] = 'El nombre debe tener entre 3 y 50 caracteres.';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
    $errores[] = 'El correo no es válido.';
}
if ($email !== $email2) {
    $errores[] = 'Los correos no coinciden.';
}
if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
    $errores[] = 'La contraseña necesita 8 caracteres como mínimo, con al menos una letra y un número.';
}
if ($password !== $password2) {
    $errores[] = 'Las contraseñas no coinciden.';
}

$creada = false;

if (!$errores) {
    // Consulta preparada: los datos del usuario nunca se pegan dentro del SQL,
    // así no hay inyección SQL.
    $consulta = mysqli_prepare($conexion, 'SELECT id FROM usuarios WHERE email = ?');
    mysqli_stmt_bind_param($consulta, 's', $email);
    mysqli_stmt_execute($consulta);
    mysqli_stmt_store_result($consulta);
    $existe = mysqli_stmt_num_rows($consulta) > 0;
    mysqli_stmt_close($consulta);

    if ($existe) {
        $errores[] = 'Ya hay una cuenta con ese correo.';
    }
}

if (!$errores) {
    // Nunca se guarda la contraseña: se guarda su hash. password_hash añade
    // una sal aleatoria y usa un algoritmo lento a propósito (bcrypt).
    $hash = password_hash($password, PASSWORD_DEFAULT);

    $insertar = mysqli_prepare($conexion, 'INSERT INTO usuarios (nombre, email, password_hash) VALUES (?, ?, ?)');
    mysqli_stmt_bind_param($insertar, 'sss', $nombre, $email, $hash);

    try {
        mysqli_stmt_execute($insertar);
        $creada = true;
    } catch (mysqli_sql_exception $e) {
        // 1062 = clave duplicada. Pasa si dos personas se registran con el
        // mismo correo a la vez y las dos pasan la comprobación anterior.
        if ($e->getCode() === 1062) {
            $errores[] = 'Ya hay una cuenta con ese correo.';
        } else {
            $errores[] = 'No se ha podido crear la cuenta. Inténtalo más tarde.';
        }
    }
    mysqli_stmt_close($insertar);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Registro de cuenta Deadneuron</title>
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
    <?php if ($creada): ?>
      <h2>Cuenta creada</h2>
      <p>Bienvenido, <?php echo htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8'); ?>. Ya puedes <a href="login.php">entrar</a>.</p>
    <?php else: ?>
      <h2>No se ha podido crear la cuenta</h2>
      <ul>
        <?php foreach ($errores as $error): ?>
          <li><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></li>
        <?php endforeach; ?>
      </ul>
      <p><a href="registro.html">Volver al formulario</a></p>
    <?php endif; ?>
  </main>
  <footer id="contacto">
    <p>Vicente Sánchez Reza · Universidad Alfonso X el Sabio</p>
  </footer>
</body>
</html>
