<?php
/**
 * LIKE de un usuario a un hilo. La clave UNIQUE (usuario_id, hilo_id)
 * impide que alguien dé dos LIKE al mismo hilo.
 */
class MeGusta
{
    public static function haDado(mysqli $conexion, int $usuarioId, int $hiloId): bool
    {
        $consulta = mysqli_prepare($conexion, 'SELECT id FROM me_gusta WHERE usuario_id = ? AND hilo_id = ?');
        mysqli_stmt_bind_param($consulta, 'ii', $usuarioId, $hiloId);
        mysqli_stmt_execute($consulta);
        mysqli_stmt_store_result($consulta);
        $existe = mysqli_stmt_num_rows($consulta) > 0;
        mysqli_stmt_close($consulta);
        return $existe;
    }

    public static function contar(mysqli $conexion, int $hiloId): int
    {
        $consulta = mysqli_prepare($conexion, 'SELECT COUNT(*) AS total FROM me_gusta WHERE hilo_id = ?');
        mysqli_stmt_bind_param($consulta, 'i', $hiloId);
        mysqli_stmt_execute($consulta);
        $total = (int) mysqli_fetch_assoc(mysqli_stmt_get_result($consulta))['total'];
        mysqli_stmt_close($consulta);
        return $total;
    }

    /**
     * Pone o quita el LIKE. Devuelve si queda puesto y el total del hilo.
     */
    public static function alternar(mysqli $conexion, int $usuarioId, int $hiloId): array
    {
        if (self::haDado($conexion, $usuarioId, $hiloId)) {
            $sql = 'DELETE FROM me_gusta WHERE usuario_id = ? AND hilo_id = ?';
            $activo = false;
        } else {
            // INSERT IGNORE: si llegan dos clics a la vez, el segundo no da error.
            $sql = 'INSERT IGNORE INTO me_gusta (usuario_id, hilo_id) VALUES (?, ?)';
            $activo = true;
        }
        $consulta = mysqli_prepare($conexion, $sql);
        mysqli_stmt_bind_param($consulta, 'ii', $usuarioId, $hiloId);
        mysqli_stmt_execute($consulta);
        mysqli_stmt_close($consulta);

        return ['activo' => $activo, 'total' => self::contar($conexion, $hiloId)];
    }
}
