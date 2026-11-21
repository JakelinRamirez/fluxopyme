<?php
declare(strict_types=1);

/**
 * Usuarios del sistema y su asignación a empresas.
 */
final class Usuario
{
    public static function listar(?string $q = null, ?int $soloEmpresaId = null): array
    {
        $sql = 'SELECT u.*, r.nombre AS rol,
                       (SELECT COUNT(*) FROM usuario_empresa ue WHERE ue.id_usuario = u.id_usuario) AS empresas_asignadas
                FROM usuarios u
                JOIN roles r ON r.id_rol = u.id_rol';
        $where = ['1=1'];
        $params = [];
        if ($soloEmpresaId !== null) {
            // Admin de empresa ve únicamente a los usuarios asignados a su empresa (excluyendo Admin General)
            $where[] = 'u.id_rol <> 1 AND EXISTS (SELECT 1 FROM usuario_empresa ue2 WHERE ue2.id_usuario = u.id_usuario AND ue2.id_empresa = :emp)';
            $params['emp'] = $soloEmpresaId;
        }
        if ($q) {
            $where[] = '(u.nombre LIKE :q OR u.email LIKE :q2 OR r.nombre LIKE :q3)';
            $params += ['q' => "%$q%", 'q2' => "%$q%", 'q3' => "%$q%"];
        }
        return DB::all($sql . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY u.nombre', $params);
    }

    public static function perteneceAEmpresa(int $idUsuario, int $idEmpresa): bool
    {
        return (int) DB::value(
            'SELECT COUNT(*) FROM usuario_empresa WHERE id_usuario = ? AND id_empresa = ?',
            [$idUsuario, $idEmpresa]
        ) > 0;
    }

    public static function activos(): array
    {
        return DB::all(
            'SELECT u.id_usuario, u.nombre, u.email, r.nombre AS rol
             FROM usuarios u JOIN roles r ON r.id_rol = u.id_rol
             WHERE u.estado = 1 ORDER BY u.nombre'
        );
    }

    public static function find(int $id): ?array
    {
        return DB::one(
            'SELECT u.*, r.nombre AS rol FROM usuarios u JOIN roles r ON r.id_rol = u.id_rol WHERE u.id_usuario = ?',
            [$id]
        );
    }

    public static function porEmail(string $email, ?int $excluirId = null): ?array
    {
        if ($excluirId !== null) {
            return DB::one('SELECT * FROM usuarios WHERE email = ? AND id_usuario <> ?', [mb_strtolower(trim($email)), $excluirId]);
        }
        return DB::one('SELECT * FROM usuarios WHERE email = ?', [mb_strtolower(trim($email))]);
    }

    public static function crear(array $data, array $empresasIds = []): int
    {
        return DB::transaction(function () use ($data, $empresasIds): int {
            $id = DB::insert('usuarios', $data);
            self::asignarEmpresas($id, $empresasIds);
            return $id;
        });
    }

    public static function actualizar(int $id, array $data, ?array $empresasIds = null): void
    {
        DB::transaction(function () use ($id, $data, $empresasIds): void {
            DB::update('usuarios', $data, 'id_usuario = :id', ['id' => $id]);
            if ($empresasIds !== null) {
                self::asignarEmpresas($id, $empresasIds);
            }
        });
    }

    public static function empresasAsignadas(int $idUsuario): array
    {
        return array_map('intval', DB::column('SELECT id_empresa FROM usuario_empresa WHERE id_usuario = ?', [$idUsuario]));
    }

    public static function asignarEmpresas(int $idUsuario, array $empresasIds): void
    {
        DB::exec('DELETE FROM usuario_empresa WHERE id_usuario = ?', [$idUsuario]);
        foreach (array_unique(array_map('intval', $empresasIds)) as $idE) {
            if ($idE > 0) {
                DB::insert('usuario_empresa', ['id_usuario' => $idUsuario, 'id_empresa' => $idE]);
            }
        }
    }
}
