<?php
/**
 * El agente deadneuronML. Es un Usuario (hereda sus datos y métodos) con
 * rol 'agente' y con acciones propias: publicar hilos destacados y responder
 * a los comentarios que le mencionan.
 */
class Agente extends Usuario
{
    public const MENCION = '@deadneuron';

    // Sobrescribe el método del padre: el agente se identifica como IA.
    public function getNombreVisible(): string
    {
        return parent::getNombreVisible() . ' · agente IA';
    }

    public function esAgente(): bool
    {
        return true;
    }

    // Devuelve el agente del blog (el usuario con rol 'agente'), o null.
    public static function obtener(mysqli $conexion): ?Agente
    {
        $resultado = mysqli_query($conexion, "SELECT * FROM usuarios WHERE rol = 'agente' ORDER BY id LIMIT 1");
        $fila = mysqli_fetch_assoc($resultado);
        return $fila ? self::desdeFila($fila) : null;
    }

    // Los hilos del agente salen destacados en la portada.
    public function publicarHilo(mysqli $conexion, string $titulo, string $contenido, ?string $fuenteUrl): int
    {
        return Hilo::crear($conexion, $this, $titulo, $contenido, $fuenteUrl, true);
    }

    public function responder(mysqli $conexion, int $hiloId, ?int $comentarioPadreId, string $contenido): int
    {
        return Comentario::crear($conexion, $this, $hiloId, $contenido, $comentarioPadreId);
    }
}
