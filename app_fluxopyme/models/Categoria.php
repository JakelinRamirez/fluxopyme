<?php
declare(strict_types=1);

/**
 * Categorías financieras (Ingresos y Gastos) vinculadas al catálogo contable.
 */
final class Categoria
{
    public static function listar(int $idEmpresa, ?string $tipo = null, bool $soloActivas = false): array
    {
        $sql = 'SELECT c.*, cc.codigo AS cuenta_codigo, cc.nombre AS cuenta_nombre,
                       (SELECT COUNT(*) FROM transacciones t WHERE t.id_categoria = c.id_categoria AND t.estado = 1) AS usos
                FROM categorias c
                LEFT JOIN cuentas_contables cc ON cc.id_cuenta = c.id_cuenta
                WHERE c.id_empresa = :emp';
        $params = ['emp' => $idEmpresa];
        if ($tipo && in_array($tipo, ['INGRESO', 'GASTO'], true)) {
            $sql .= ' AND c.tipo = :tipo';
            $params['tipo'] = $tipo;
        }
        if ($soloActivas) {
            $sql .= ' AND c.estado = 1';
        }
        return DB::all($sql . ' ORDER BY c.tipo, c.nombre', $params);
    }

    public static function find(int $idCategoria, int $idEmpresa): ?array
    {
        return DB::one('SELECT * FROM categorias WHERE id_categoria = ? AND id_empresa = ?', [$idCategoria, $idEmpresa]);
    }

    public static function existeNombre(int $idEmpresa, string $tipo, string $nombre, ?int $excluirId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM categorias WHERE id_empresa = ? AND tipo = ? AND nombre = ?';
        $params = [$idEmpresa, $tipo, $nombre];
        if ($excluirId !== null) {
            $sql .= ' AND id_categoria <> ?';
            $params[] = $excluirId;
        }
        return (int) DB::value($sql, $params) > 0;
    }

    public static function crear(array $data): int
    {
        return DB::insert('categorias', $data);
    }

    public static function actualizar(int $idCategoria, int $idEmpresa, array $data): void
    {
        DB::update('categorias', $data, 'id_categoria = :id AND id_empresa = :emp', ['id' => $idCategoria, 'emp' => $idEmpresa]);
    }

    public static function tieneTransacciones(int $idCategoria): bool
    {
        return (int) DB::value('SELECT COUNT(*) FROM transacciones WHERE id_categoria = ?', [$idCategoria]) > 0;
    }
}
