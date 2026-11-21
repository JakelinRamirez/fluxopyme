<?php
declare(strict_types=1);

/**
 * Empleados por empresa (El Salvador: DUI, NUP AFP, ISSS).
 */
final class Empleado
{
    public const DEPARTAMENTOS = ['ADMINISTRACION' => 'Administración', 'VENTAS' => 'Ventas', 'OPERACIONES' => 'Operaciones'];

    public static function listar(int $idEmpresa, ?string $q = null, bool $soloActivos = false): array
    {
        $sql = 'SELECT * FROM empleados WHERE id_empresa = :emp';
        $params = ['emp' => $idEmpresa];
        if ($soloActivos) {
            $sql .= ' AND estado = 1';
        }
        if ($q) {
            $sql .= ' AND (nombres LIKE :q OR apellidos LIKE :q2 OR dui LIKE :q3 OR cargo LIKE :q4)';
            $params += ['q' => "%$q%", 'q2' => "%$q%", 'q3' => "%$q%", 'q4' => "%$q%"];
        }
        return DB::all($sql . ' ORDER BY estado DESC, apellidos, nombres', $params);
    }

    public static function find(int $id, int $idEmpresa): ?array
    {
        return DB::one('SELECT * FROM empleados WHERE id_empleado = ? AND id_empresa = ?', [$id, $idEmpresa]);
    }

    public static function existeDui(int $idEmpresa, string $dui, ?int $excluirId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM empleados WHERE id_empresa = ? AND dui = ?';
        $params = [$idEmpresa, $dui];
        if ($excluirId !== null) {
            $sql .= ' AND id_empleado <> ?';
            $params[] = $excluirId;
        }
        return (int) DB::value($sql, $params) > 0;
    }

    public static function crear(array $data): int
    {
        return DB::insert('empleados', $data);
    }

    public static function actualizar(int $id, int $idEmpresa, array $data): void
    {
        DB::update('empleados', $data, 'id_empleado = :id AND id_empresa = :emp', ['id' => $id, 'emp' => $idEmpresa]);
    }
}
