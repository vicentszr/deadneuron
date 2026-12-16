<?php
/**
 * Usuario del blog. Agrupa los datos de una cuenta y todo lo que se hace
 * con ella en la base de datos (registrar, buscar y comprobar la contraseña).
 * Los atributos son privados: desde fuera solo se leen con los getters.
 */
class Usuario
{
    private int $id;
    private string $nombre;
    private string $email;
    private string $passwordHash;
    private string $rol;
    private string $fechaRegistro;

    public function __construct(int $id, string $nombre, string $email, string $passwordHash, string $rol = 'usuario', string $fechaRegistro = '')
    {
        $this->id = $id;
        $this->nombre = $nombre;
        $this->email = $email;
        $this->passwordHash = $passwordHash;
        $this->rol = $rol;
        $this->fechaRegistro = $fechaRegistro;
    }

    public function getId(): int { return $this->id; }
    public function getNombre(): string { return $this->nombre; }
    public function getEmail(): string { return $this->email; }
    public function getRol(): string { return $this->rol; }
    public function getFechaRegistro(): string { return $this->fechaRegistro; }

    // Nombre que se muestra en la web. Agente lo sobrescribe (polimorfismo).
    public function getNombreVisible(): string
    {
        return $this->nombre;
    }

    public function esAdmin(): bool
    {
        return $this->rol === 'admin';
    }

    public function esAgente(): bool
    {
        return false;
    }

    // Puede borrar un hilo o comentario si es suyo o si es administrador.
    public function puedeModerar(int $autorId): bool
    {
        return $this->esAdmin() || $this->id === $autorId;
    }

    public function verificarPassword(string $password): bool
    {
        // password_verify compara la contraseña escrita con el hash guardado.
        return password_verify($password, $this->passwordHash);
    }

    /**
     * Crea el objeto adecuado a partir de una fila de la tabla usuarios:
     * si el rol es 'agente' devuelve un Agente, si no, un Usuario.
     */
    public static function desdeFila(array $fila): Usuario
    {
        $clase = $fila['rol'] === 'agente' ? Agente::class : Usuario::class;
        return new $clase(
            (int) $fila['id'],
            $fila['nombre'],
            $fila['email'],
            $fila['password_hash'],
            $fila['rol'],
            $fila['fecha_registro'] ?? ''
        );
    }

    /**
     * Mismas comprobaciones que registro.js. El JavaScript se puede saltar
     * (desde las DevTools o con una petición a mano), así que el servidor
     * vuelve a validarlo todo. Devuelve la lista de errores (vacía si no hay).
     */
    public static function validar(string $nombre, string $email, string $email2, string $password, string $password2): array
    {
        $errores = [];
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
        return $errores;
    }

    public static function buscarPorEmail(mysqli $conexion, string $email): ?Usuario
    {
        // Consulta preparada: el correo nunca se pega dentro del SQL.
        $consulta = mysqli_prepare($conexion, 'SELECT * FROM usuarios WHERE email = ?');
        mysqli_stmt_bind_param($consulta, 's', $email);
        mysqli_stmt_execute($consulta);
        $fila = mysqli_fetch_assoc(mysqli_stmt_get_result($consulta));
        mysqli_stmt_close($consulta);

        return $fila ? self::desdeFila($fila) : null;
    }

    public static function buscarPorId(mysqli $conexion, int $id): ?Usuario
    {
        $consulta = mysqli_prepare($conexion, 'SELECT * FROM usuarios WHERE id = ?');
        mysqli_stmt_bind_param($consulta, 'i', $id);
        mysqli_stmt_execute($consulta);
        $fila = mysqli_fetch_assoc(mysqli_stmt_get_result($consulta));
        mysqli_stmt_close($consulta);

        return $fila ? self::desdeFila($fila) : null;
    }

    public static function existeEmail(mysqli $conexion, string $email): bool
    {
        return self::buscarPorEmail($conexion, $email) !== null;
    }

    /**
     * Guarda un usuario nuevo y lo devuelve. Nunca se guarda la contraseña:
     * se guarda su hash (password_hash añade una sal aleatoria y usa bcrypt,
     * un algoritmo lento a propósito).
     * Lanza mysqli_sql_exception si el correo ya existe (clave UNIQUE).
     */
    public static function registrar(mysqli $conexion, string $nombre, string $email, string $password): Usuario
    {
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $insertar = mysqli_prepare($conexion, 'INSERT INTO usuarios (nombre, email, password_hash) VALUES (?, ?, ?)');
        mysqli_stmt_bind_param($insertar, 'sss', $nombre, $email, $hash);
        mysqli_stmt_execute($insertar);
        mysqli_stmt_close($insertar);

        return new Usuario(mysqli_insert_id($conexion), $nombre, $email, $hash);
    }

    public static function contar(mysqli $conexion): int
    {
        $resultado = mysqli_query($conexion, "SELECT COUNT(*) AS total FROM usuarios WHERE rol <> 'agente'");
        return (int) mysqli_fetch_assoc($resultado)['total'];
    }
}
