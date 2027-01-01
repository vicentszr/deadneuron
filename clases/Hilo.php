<?php
/**
 * Un hilo del blog: los que publica el agente (portada) y los que crean
 * los usuarios en la sección humana.
 */
class Hilo
{
    // Consulta base: el hilo, su autor y cuántos comentarios y LIKE tiene.
    private const SELECT = 'SELECT h.*, u.nombre AS autor_nombre, u.rol AS autor_rol,
            (SELECT COUNT(*) FROM comentarios c WHERE c.hilo_id = h.id) AS total_comentarios,
            (SELECT COUNT(*) FROM me_gusta m WHERE m.hilo_id = h.id) AS total_me_gusta
        FROM hilos h JOIN usuarios u ON u.id = h.usuario_id';

    private int $id;
    private int $usuarioId;
    private string $autorNombre;
    private string $autorRol;
    private string $titulo;
    private string $contenido;
    private ?string $fuenteUrl;
    private bool $destacado;
    private string $fecha;
    private int $totalComentarios;
    private int $totalMeGusta;

    public function __construct(array $fila)
    {
        $this->id = (int) $fila['id'];
        $this->usuarioId = (int) $fila['usuario_id'];
        $this->autorNombre = $fila['autor_nombre'];
        $this->autorRol = $fila['autor_rol'];
        $this->titulo = $fila['titulo'];
        $this->contenido = $fila['contenido'];
        $this->fuenteUrl = $fila['fuente_url'];
        $this->destacado = (bool) $fila['destacado'];
        $this->fecha = $fila['fecha'];
        $this->totalComentarios = (int) $fila['total_comentarios'];
        $this->totalMeGusta = (int) $fila['total_me_gusta'];
    }

    public function getId(): int { return $this->id; }
    public function getUsuarioId(): int { return $this->usuarioId; }
    public function getTitulo(): string { return $this->titulo; }
    public function getContenido(): string { return $this->contenido; }
    public function getFuenteUrl(): ?string { return $this->fuenteUrl; }
    public function getFecha(): string { return $this->fecha; }
    public function getTotalComentarios(): int { return $this->totalComentarios; }
    public function getTotalMeGusta(): int { return $this->totalMeGusta; }
    public function esDestacado(): bool { return $this->destacado; }
    public function esDelAgente(): bool { return $this->autorRol === 'agente'; }

    public function getAutor(): string
    {
        return $this->esDelAgente() ? $this->autorNombre . ' · agente IA' : $this->autorNombre;
    }

    // Primeras líneas del contenido para las tarjetas de la portada.
    public function getResumen(int $caracteres = 180): string
    {
        $texto = preg_replace('/\s+/', ' ', $this->contenido);
        return mb_strlen($texto) > $caracteres ? mb_substr($texto, 0, $caracteres) . '…' : $texto;
    }

    // Datos públicos del hilo para las respuestas JSON de la API.
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'titulo' => $this->titulo,
            'resumen' => $this->getResumen(),
            'autor' => $this->getAutor(),
            'del_agente' => $this->esDelAgente(),
            'fuente_url' => $this->fuenteUrl,
            'fecha' => $this->fecha,
            'total_comentarios' => $this->totalComentarios,
            'total_me_gusta' => $this->totalMeGusta,
            'url' => 'hilo.php?id=' . $this->id,
        ];
    }

    /**
     * Lista hilos. Filtros opcionales:
     *  'tipo' => 'agente' | 'humano', 'usuario_id' => int, 'q' => texto, 'limite' => int
     * Todos los valores van como parámetros de una consulta preparada.
     */
    public static function listar(mysqli $conexion, array $filtros = []): array
    {
        $condiciones = [];
        $tipos = '';
        $valores = [];

        if (($filtros['tipo'] ?? '') === 'agente') {
            $condiciones[] = "u.rol = 'agente'";
        } elseif (($filtros['tipo'] ?? '') === 'humano') {
            $condiciones[] = "u.rol <> 'agente'";
        }
        if (!empty($filtros['usuario_id'])) {
            $condiciones[] = 'h.usuario_id = ?';
            $tipos .= 'i';
            $valores[] = (int) $filtros['usuario_id'];
        }
        if (isset($filtros['q']) && trim($filtros['q']) !== '') {
            $condiciones[] = '(h.titulo LIKE ? OR h.contenido LIKE ?)';
            // % y _ son comodines en LIKE: se escapan para buscarlos como texto normal.
            $patron = '%' . addcslashes(trim($filtros['q']), '%_\\') . '%';
            $tipos .= 'ss';
            array_push($valores, $patron, $patron);
        }

        $sql = self::SELECT;
        if ($condiciones) {
            $sql .= ' WHERE ' . implode(' AND ', $condiciones);
        }
        $sql .= ' ORDER BY h.fecha DESC, h.id DESC LIMIT ?';
        $tipos .= 'i';
        $valores[] = min(max((int) ($filtros['limite'] ?? 20), 1), 100);

        $consulta = mysqli_prepare($conexion, $sql);
        mysqli_stmt_bind_param($consulta, $tipos, ...$valores);
        mysqli_stmt_execute($consulta);
        $resultado = mysqli_stmt_get_result($consulta);

        $hilos = [];
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $hilos[] = new Hilo($fila);
        }
        mysqli_stmt_close($consulta);
        return $hilos;
    }

    /** Número de hilos publicados por el agente (para el panel de la portada). */
    public static function contarDelAgente(mysqli $conexion): int
    {
        $sql = "SELECT COUNT(*) AS total FROM hilos h JOIN usuarios u ON u.id = h.usuario_id WHERE u.rol = 'agente'";
        $resultado = mysqli_query($conexion, $sql);
        return (int) mysqli_fetch_assoc($resultado)['total'];
    }

    public static function buscarPorId(mysqli $conexion, int $id): ?Hilo
    {
        $consulta = mysqli_prepare($conexion, self::SELECT . ' WHERE h.id = ?');
        mysqli_stmt_bind_param($consulta, 'i', $id);
        mysqli_stmt_execute($consulta);
        $fila = mysqli_fetch_assoc(mysqli_stmt_get_result($consulta));
        mysqli_stmt_close($consulta);
        return $fila ? new Hilo($fila) : null;
    }

    public static function validar(string $titulo, string $contenido, ?string $fuenteUrl): array
    {
        $errores = [];
        if (mb_strlen($titulo) < 5 || mb_strlen($titulo) > 150) {
            $errores[] = 'El título debe tener entre 5 y 150 caracteres.';
        }
        if (mb_strlen($contenido) < 20 || mb_strlen($contenido) > 10000) {
            $errores[] = 'El contenido debe tener entre 20 y 10000 caracteres.';
        }
        // Solo enlaces http o https: así no se cuela un "javascript:" en un enlace.
        if ($fuenteUrl !== null && $fuenteUrl !== '' &&
            (!filter_var($fuenteUrl, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $fuenteUrl) || strlen($fuenteUrl) > 500)) {
            $errores[] = 'La fuente debe ser un enlace que empiece por http:// o https://.';
        }
        return $errores;
    }

    // Inserta el hilo y devuelve su id. Se valida antes de llamar a este método.
    public static function crear(mysqli $conexion, Usuario $autor, string $titulo, string $contenido, ?string $fuenteUrl, bool $destacado = false): int
    {
        $usuarioId = $autor->getId();
        $fuente = ($fuenteUrl === null || $fuenteUrl === '') ? null : $fuenteUrl;
        $marcado = $destacado ? 1 : 0;

        $insertar = mysqli_prepare($conexion, 'INSERT INTO hilos (usuario_id, titulo, contenido, fuente_url, destacado) VALUES (?, ?, ?, ?, ?)');
        mysqli_stmt_bind_param($insertar, 'isssi', $usuarioId, $titulo, $contenido, $fuente, $marcado);
        mysqli_stmt_execute($insertar);
        mysqli_stmt_close($insertar);
        return mysqli_insert_id($conexion);
    }

    // Borra el hilo. Sus comentarios y LIKE se borran solos (ON DELETE CASCADE).
    public function eliminar(mysqli $conexion): void
    {
        $borrar = mysqli_prepare($conexion, 'DELETE FROM hilos WHERE id = ?');
        mysqli_stmt_bind_param($borrar, 'i', $this->id);
        mysqli_stmt_execute($borrar);
        mysqli_stmt_close($borrar);
    }
}
