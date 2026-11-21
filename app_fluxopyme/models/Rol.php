<?php
declare(strict_types=1);

/**
 * Roles y permisos (RBAC).
 */
final class Rol
{
    public static function listar(): array
    {
        return DB::all(
            'SELECT r.*,
                    (SELECT COUNT(*) FROM usuarios u WHERE u.id_rol = r.id_rol) AS usuarios,
                    (SELECT COUNT(*) FROM rol_permiso rp WHERE rp.id_rol = r.id_rol) AS permisos
             FROM roles r ORDER BY r.id_rol'
        );
    }

    public static function find(int $id): ?array
    {
        return DB::one('SELECT * FROM roles WHERE id_rol = ?', [$id]);
    }

    public static function permisosPorModulo(): array
    {
        $rows = DB::all('SELECT * FROM permisos ORDER BY modulo, id_permiso');
        $grupos = [];
        foreach ($rows as $r) {
            $grupos[$r['modulo']][] = $r;
        }
        return $grupos;
    }

    public static function permisosIds(int $idRol): array
    {
        return array_map('intval', DB::column('SELECT id_permiso FROM rol_permiso WHERE id_rol = ?', [$idRol]));
    }

    public static function crear(string $nombre, string $descripcion, array $permisosIds): int
    {
        return DB::transaction(function () use ($nombre, $descripcion, $permisosIds): int {
            $id = DB::insert('roles', [
                'nombre'      => $nombre,
                'descripcion' => $descripcion ?: null,
                'es_sistema'  => 0,
            ]);
            self::sincronizarPermisos($id, $permisosIds);
            return $id;
        });
    }

    public static function actualizar(int $idRol, string $nombre, string $descripcion, array $permisosIds): void
    {
        DB::transaction(function () use ($idRol, $nombre, $descripcion, $permisosIds): void {
            DB::update('roles', ['nombre' => $nombre, 'descripcion' => $descripcion ?: null], 'id_rol = :id', ['id' => $idRol]);
            self::sincronizarPermisos($idRol, $permisosIds);
        });
    }

    public static function sincronizarPermisos(int $idRol, array $permisosIds): void
    {
        DB::exec('DELETE FROM rol_permiso WHERE id_rol = ?', [$idRol]);
        $validos = array_flip(array_map('intval', DB::column('SELECT id_permiso FROM permisos')));
        foreach (array_unique(array_map('intval', $permisosIds)) as $idP) {
            if (isset($validos[$idP])) {
                DB::insert('rol_permiso', ['id_rol' => $idRol, 'id_permiso' => $idP]);
            }
        }
    }

    public static function eliminar(int $idRol): bool
    {
        $rol = self::find($idRol);
        if (!$rol || (int) $rol['es_sistema'] === 1) {
            return false;
        }
        $usados = (int) DB::value('SELECT COUNT(*) FROM usuarios WHERE id_rol = ?', [$idRol]);
        if ($usados > 0) {
            return false;
        }
        DB::exec('DELETE FROM roles WHERE id_rol = ?', [$idRol]);
        return true;
    }
}
