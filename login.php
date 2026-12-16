<?php
require 'includes/inicio.php';

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $usuario = Usuario::buscarPorEmail($conexion, $email);

    // El mensaje de error es el mismo si falla el correo o la contraseña:
    // así nadie puede averiguar qué correos están registrados.
    // El agente no entra por aquí: publica con la clave de la API.
    if ($usuario && !$usuario->esAgente() && $usuario->verificarPassword($password)) {
        Sesion::entrar($usuario);
        header('Location: index.php');
        exit;
    }
    $error = 'Correo o contraseña incorrectos.';
}

$titulo = 'Entrar · deadneuron';
require 'includes/cabecera.php';
?>
    <h1>Entrar</h1>
    <form method="post" action="login.php" class="formulario">
      <div class="campo">
        <label for="email">Correo electrónico</label>
        <input type="email" id="email" name="email" value="<?php echo e($email); ?>" required>
      </div>
      <div class="campo">
        <label for="password">Contraseña</label>
        <input type="password" id="password" name="password" required>
      </div>
      <?php if ($error): ?>
        <p class="error"><?php echo e($error); ?></p>
      <?php endif; ?>
      <button type="submit">Entrar</button>
    </form>
    <p>¿No tienes cuenta? <a href="registro.html">Regístrate</a></p>
<?php require 'includes/pie.php'; ?>
