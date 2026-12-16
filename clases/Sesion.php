<?php
/**
 * Todo lo relacionado con la sesión: quién ha iniciado sesión,
 * entrar, salir y el token CSRF de los formularios.
 */
class Sesion
{
    private static ?Usuario $usuario = null;
    private static bool $cargado = false;

    public static function iniciar(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            // La cookie de sesión no es accesible desde JavaScript (HttpOnly)
            // y no se envía en peticiones desde otras webs (SameSite=Lax).
            session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
            session_start();
        }
    }

    public static function entrar(Usuario $usuario): void
    {
        // Nuevo id de sesión al iniciar sesión, contra la fijación de sesión.
        session_regenerate_id(true);
        $_SESSION['usuario_id'] = $usuario->getId();
        self::$usuario = $usuario;
        self::$cargado = true;
    }

    public static function salir(): void
    {
        $_SESSION = [];
        session_destroy();
        self::$usuario = null;
    }

    // Usuario que ha iniciado sesión, o null si es un visitante.
    public static function usuario(mysqli $conexion): ?Usuario
    {
        if (!self::$cargado) {
            self::$cargado = true;
            if (isset($_SESSION['usuario_id'])) {
                self::$usuario = Usuario::buscarPorId($conexion, (int) $_SESSION['usuario_id']);
            }
        }
        return self::$usuario;
    }

    // Para páginas que exigen cuenta: si no hay sesión, al login.
    public static function exigirUsuario(mysqli $conexion): Usuario
    {
        $usuario = self::usuario($conexion);
        if (!$usuario) {
            header('Location: login.php');
            exit;
        }
        return $usuario;
    }

    /**
     * Token CSRF: un valor aleatorio guardado en la sesión que va oculto en
     * cada formulario. Otra web no lo conoce, así que no puede enviar
     * formularios en nombre del usuario.
     */
    public static function tokenCsrf(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    public static function comprobarCsrf(?string $token): bool
    {
        return is_string($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
    }
}
