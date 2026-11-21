<?php
declare(strict_types=1);

/**
 * Proyecciones financieras guardadas.
 */
final class Proyeccion
{
    public static function listar(int $idEmpresa): array
    {
        return DB::all(
            'SELECT pr.*, u.nombre AS usuario
             FROM proyecciones pr
             JOIN usuarios u ON u.id_usuario = pr.id_usuario
             WHERE pr.id_empresa = ?
             ORDER BY pr.created_at DESC',
            [$idEmpresa]
        );
    }

    public static function find(int $id, int $idEmpresa): ?array
    {
        return DB::one('SELECT * FROM proyecciones WHERE id_proyeccion = ? AND id_empresa = ?', [$id, $idEmpresa]);
    }

    public static function crear(array $data): int
    {
        return DB::insert('proyecciones', $data);
    }

    public static function eliminar(int $id, int $idEmpresa): void
    {
        DB::exec('DELETE FROM proyecciones WHERE id_proyeccion = ? AND id_empresa = ?', [$id, $idEmpresa]);
    }
}
