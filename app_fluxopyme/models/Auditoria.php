<?php
declare(strict_types=1);

/**
 * Bitácora de auditoría.
 */
final class Auditoria
{
    public static function registrar(string $modulo, string $accion, string $detalle = '', ?int $idUsuario = null): void
    {
        try {
            DB::insert('auditoria', [
                'id_usuario' => $idUsuario ?? Auth::id(),
                'id_empresa' => isset($_SESSION['empresa_id']) ? (int) $_SESSION['empresa_id'] : null,
                'modulo'     => mb_substr($modulo, 0, 40),
                'accion'     => mb_substr($accion, 0, 40),
                'detalle'    => mb_substr($detalle, 0, 2000),
                'ip'         => ip_cliente(),
            ]);
        } catch (Throwable $e) {
            error_log('[FluxoPyme] No se pudo registrar auditoría: ' . $e->getMessage());
        }
    }

    public static function listar(array $f, int $limit, int $offset): array
    {
        [$where, $params] = self::filtros($f);
        return DB::all(
            "SELECT a.*, u.nombre AS usuario, e.nombre_comercial AS empresa
             FROM auditoria a
             LEFT JOIN usuarios u ON u.id_usuario = a.id_usuario
             LEFT JOIN empresas e ON e.id_empresa = a.id_empresa
             WHERE $where ORDER BY a.id_auditoria DESC LIMIT $limit OFFSET $offset",
            $params
        );
    }

    public static function contar(array $f): int
    {
        [$where, $params] = self::filtros($f);
        return (int) DB::value("SELECT COUNT(*) FROM auditoria a WHERE $where", $params);
    }

    public static function modulos(): array
    {
        return DB::column('SELECT DISTINCT modulo FROM auditoria ORDER BY modulo');
    }

    private static function filtros(array $f): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($f['modulo'])) {
            $where[] = 'a.modulo = :modulo';
            $params['modulo'] = $f['modulo'];
        }
        if (!empty($f['desde'])) {
            $where[] = 'a.fecha >= :desde';
            $params['desde'] = $f['desde'] . ' 00:00:00';
        }
        if (!empty($f['hasta'])) {
            $where[] = 'a.fecha <= :hasta';
            $params['hasta'] = $f['hasta'] . ' 23:59:59';
        }
        if (!empty($f['q'])) {
            $where[] = '(a.detalle LIKE :q OR a.accion LIKE :q2)';
            $params['q'] = '%' . $f['q'] . '%';
            $params['q2'] = '%' . $f['q'] . '%';
        }
        return [implode(' AND ', $where), $params];
    }
}
