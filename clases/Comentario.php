<?php
/**
 * Comentario de un hilo. Si tiene comentario padre, es una respuesta
 * (por ejemplo, la del agente a quien le mencionó).
 */
class Comentario
{
    private const SELECT = 'SELECT c.*, u.nombre AS autor_nombre, u.rol AS autor_rol
        FROM comentarios c JOIN usuarios u ON u.id = c.usuario_id';

    private int $id;
    private int $hiloId;
    private int $usuarioId;
    private ?int $padreId;
    private string $autorNombre;
    private string $autorRol;
    private string $contenido;
    private string $fecha;

    public function __construct(array $fila)
    {
        $this->id = (int) $fila['id'];
        $this->hiloId = (int) $fila['hilo_id'];
        $this->usuarioId = (int) $fila['usuario_id'];
        $this->padreId = $fila['comentario_padre_id'] !== null ? (int) $fila['comentario_padre_id'] : null;
        $this->autorNombre = $fila['autor_nombre'];
        $this->autorRol = $fila['autor_rol'];
        $this->contenido = $fila['contenido'];
        $this->fecha = $fila['fecha'];
    }

    public function getId(): int { return $this->id; }
    public function getHiloId(): int { return $this->hiloId; }
    public function getUsuarioId(): int { return $this->usuarioId; }
    public function getPadreId(): ?int { return $this->padreId; }
    public function getContenido(): string { return $this->contenido; }
    public function getFecha(): string { return $this->fecha; }
    public function esDelAgente(): bool { return $this->autorRol === 'agente'; }

    public function getAutor(): string
    {
        return $this->esDelAgente() ? $this->autorNombre . ' · agente IA' : $this->autorNombre;
    }

    // Datos públicos del comentario para la API. $usuario decide si puede borrarlo.
    public function toArray(?Usuario $usuario = null): array
    {
        return [
            'id' => $this->id,
            'hilo_id' => $this->hiloId,
            'padre_id' => $this->padreId,
            'autor' => $this->getAutor(),
            'del_agente' => $this->esDelAgente(),
            'contenido' => $this->contenido,
            'fecha' => $this->fecha,
            'puede_borrar' => $usuario ? $usuario->puedeModerar($this->usuarioId) : false,
        ];
    }

    public function mencionaAlAgente(): bool
    {
        return stripos($this->contenido, Agente::MENCION) !== false;
    }

    public static function listarPorHilo(mysqli $conexion, int $hiloId): array
    {
        $consulta = mysqli_prepare($conexion, self::SELECT . ' WHERE c.hilo_id = ? ORDER BY c.fecha, c.id');
        mysqli_stmt_bind_param($consulta, 'i', $hiloId);
        mysqli_stmt_execute($consulta);
        $resultado = mysqli_stmt_get_result($consulta);

        $comentarios = [];
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $comentarios[] = new Comentario($fila);
        }
        mysqli_stmt_close($consulta);
        return $comentarios;
    }

    public static function buscarPorId(mysqli $conexion, int $id): ?Comentario
    {
        $consulta = mysqli_prepare($conexion, self::SELECT . ' WHERE c.id = ?');
        mysqli_stmt_bind_param($consulta, 'i', $id);
        mysqli_stmt_execute($consulta);
        $fila = mysqli_fetch_assoc(mysqli_stmt_get_result($consulta));
        mysqli_stmt_close($consulta);
        return $fila ? new Comentario($fila) : null;
    }

    public static function contarDeUsuario(mysqli $conexion, int $usuarioId): int
    {
        $consulta = mysqli_prepare($conexion, 'SELECT COUNT(*) AS total FROM comentarios WHERE usuario_id = ?');
        mysqli_stmt_bind_param($consulta, 'i', $usuarioId);
        mysqli_stmt_execute($consulta);
        $total = (int) mysqli_fetch_assoc(mysqli_stmt_get_result($consulta))['total'];
        mysqli_stmt_close($consulta);
        return $total;
    }

    /**
     * Comentarios que mencionan al agente y que el agente todavía no ha
     * respondido. Devuelve también el hilo para que el agente tenga contexto.
     */
    public static function pendientesDelAgente(mysqli $conexion, Agente $agente, int $limite = 10): array
    {
        $agenteId = $agente->getId();
        $patron = '%' . Agente::MENCION . '%';
        $sql = 'SELECT c.id, c.hilo_id, c.contenido, c.fecha, u.nombre AS autor,
                       h.titulo AS hilo_titulo, h.contenido AS hilo_contenido
                FROM comentarios c
                JOIN usuarios u ON u.id = c.usuario_id
                JOIN hilos h ON h.id = c.hilo_id
                WHERE c.contenido LIKE ? AND c.usuario_id <> ?
                  AND NOT EXISTS (SELECT 1 FROM comentarios r
                                  WHERE r.comentario_padre_id = c.id AND r.usuario_id = ?)
                ORDER BY c.fecha LIMIT ?';
        $consulta = mysqli_prepare($conexion, $sql);
        mysqli_stmt_bind_param($consulta, 'siii', $patron, $agenteId, $agenteId, $limite);
        mysqli_stmt_execute($consulta);
        $filas = mysqli_fetch_all(mysqli_stmt_get_result($consulta), MYSQLI_ASSOC);
        mysqli_stmt_close($consulta);
        return $filas;
    }

    public static function validar(string $contenido): array
    {
        $largo = mb_strlen(trim($contenido));
        if ($largo < 1 || $largo > 2000) {
            return ['El comentario debe tener entre 1 y 2000 caracteres.'];
        }
        return [];
    }

    /**
     * Inserta el comentario y devuelve su id. Si se responde a otro comentario,
     * se comprueba que ese comentario es del mismo hilo.
     */
    public static function crear(mysqli $conexion, Usuario $autor, int $hiloId, string $contenido, ?int $padreId = null): int
    {
        if ($padreId !== null) {
            $padre = self::buscarPorId($conexion, $padreId);
            if (!$padre || $padre->getHiloId() !== $hiloId) {
                $padreId = null;
            }
        }
        $usuarioId = $autor->getId();
        $texto = trim($contenido);

        $insertar = mysqli_prepare($conexion, 'INSERT INTO comentarios (hilo_id, usuario_id, comentario_padre_id, contenido) VALUES (?, ?, ?, ?)');
        mysqli_stmt_bind_param($insertar, 'iiis', $hiloId, $usuarioId, $padreId, $texto);
        mysqli_stmt_execute($insertar);
        mysqli_stmt_close($insertar);
        return mysqli_insert_id($conexion);
    }

    public function eliminar(mysqli $conexion): void
    {
        $borrar = mysqli_prepare($conexion, 'DELETE FROM comentarios WHERE id = ?');
        mysqli_stmt_bind_param($borrar, 'i', $this->id);
        mysqli_stmt_execute($borrar);
        mysqli_stmt_close($borrar);
    }
}
