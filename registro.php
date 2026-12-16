<?php
require 'includes/inicio.php';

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

// La validación vive en la clase Usuario: la misma regla en un solo sitio.
$errores = Usuario::validar($nombre, $email, $email2, $password, $password2);

if (!$errores && Usuario::existeEmail($conexion, $email)) {
    $errores[] = 'Ya hay una cuenta con ese correo.';
}

$creada = false;
if (!$errores) {
    try {
        Usuario::registrar($conexion, $nombre, $email, $password);
        $creada = true;
    } catch (mysqli_sql_exception $e) {
        // 1062 = clave duplicada. Pasa si dos personas se registran con el
        // mismo correo a la vez y las dos pasan la comprobación anterior.
        $errores[] = $e->getCode() === 1062
            ? 'Ya hay una cuenta con ese correo.'
            : 'No se ha podido crear la cuenta. Inténtalo más tarde.';
    }
}

$titulo = 'Registro · deadneuron';
require 'includes/cabecera.php';
?>
    <?php if ($creada): ?>
      <h1>Cuenta creada</h1>
      <p>Bienvenido, <?php echo e($nombre); ?>. Ya puedes <a href="login.php">entrar</a>.</p>
    <?php else: ?>
      <h1>No se ha podido crear la cuenta</h1>
      <ul>
        <?php foreach ($errores as $error): ?>
          <li class="error"><?php echo e($error); ?></li>
        <?php endforeach; ?>
      </ul>
      <p><a href="registro.html">Volver al formulario</a></p>
    <?php endif; ?>
<?php require 'includes/pie.php'; ?>
