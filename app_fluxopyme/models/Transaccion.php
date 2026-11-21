<?php
declare(strict_types=1);

/**
 * Transacciones operativas (Ingresos y Gastos).
 */
final class Transaccion
{
    public const COMPROBANTES = ['FACTURA' => 'Factura consumidor final', 'CCF' => 'Comprobante de crédito fiscal', 'RECIBO' => 'Recibo', 'TICKET' => 'Ticket', 'OTRO' => 'Otro'];
    public const METODOS = ['EFECTIVO' => 'Efectivo', 'TRANSFERENCIA' => 'Transferencia bancaria', 'TARJETA' => 'Tarjeta', 'CHEQUE' => 'Cheque'];

    public static function listar(int $idEmpresa, array $f, int $limit = POR_PAGINA, int $offset = 0): array
    {
        [$where, $params] = self::filtros($idEmpresa, $f);
        return DB::all(
            "SELECT t.*, c.nombre AS categoria, u.nombre AS usuario, p.anio, p.estado AS periodo_estado
             FROM transacciones t
             JOIN categorias c ON c.id_categoria = t.id_categoria
             JOIN usuarios u ON u.id_usuario = t.id_usuario
             JOIN periodos_fiscales p ON p.id_periodo = t.id_periodo
             WHERE $where
             ORDER BY t.fecha DESC, t.id_transaccion DESC
             LIMIT $limit OFFSET $offset",
            $params
        );
    }

    public static function todasParaExportar(int $idEmpresa, array $f): array
    {
        [$where, $params] = self::filtros($idEmpresa, $f);
        return DB::all(
            "SELECT t.*, c.nombre AS categoria, u.nombre AS usuario
             FROM transacciones t
             JOIN categorias c ON c.id_categoria = t.id_categoria
             JOIN usuarios u ON u.id_usuario = t.id_usuario
             WHERE $where
             ORDER BY t.fecha ASC, t.id_transaccion ASC",
            $params
        );
    }

    public static function contar(int $idEmpresa, array $f): int
    {
        [$where, $params] = self::filtros($idEmpresa, $f);
        return (int) DB::value("SELECT COUNT(*) FROM transacciones t WHERE $where", $params);
    }

    public static function find(int $id, int $idEmpresa): ?array
    {
        return DB::one(
            'SELECT t.*, c.nombre AS categoria, p.estado AS periodo_estado, p.anio
             FROM transacciones t
             JOIN categorias c ON c.id_categoria = t.id_categoria
             JOIN periodos_fiscales p ON p.id_periodo = t.id_periodo
             WHERE t.id_transaccion = ? AND t.id_empresa = ?',
            [$id, $idEmpresa]
        );
    }

    public static function crear(array $data): int
    {
        return DB::insert('transacciones', $data);
    }

    public static function actualizar(int $id, int $idEmpresa, array $data): void
    {
        DB::update('transacciones', $data, 'id_transaccion = :id AND id_empresa = :emp', ['id' => $id, 'emp' => $idEmpresa]);
    }

    public static function anular(int $id, int $idEmpresa, string $motivo): void
    {
        DB::update(
            'transacciones',
            ['estado' => 0, 'motivo_anulacion' => $motivo],
            'id_transaccion = :id AND id_empresa = :emp',
            ['id' => $id, 'emp' => $idEmpresa]
        );
    }

    /**
     * Resumen financiero exigido por el criterio 5 de la rúbrica:
     * ingresos totales, gastos totales, resultado financiero y % de gastos cuando ingresos > 0.
     */
    public static function resumenFinanciero(int $idEmpresa, array $f = []): array
    {
        $f['solo_activos'] = true;
        [$where, $params] = self::filtros($idEmpresa, $f);
        $row = DB::one(
            "SELECT
                COALESCE(SUM(CASE WHEN t.tipo = 'INGRESO' THEN t.monto ELSE 0 END), 0) AS ingresos,
                COALESCE(SUM(CASE WHEN t.tipo = 'GASTO'   THEN t.monto ELSE 0 END), 0) AS gastos,
                COUNT(*) AS cantidad
             FROM transacciones t WHERE $where",
            $params
        );
        return self::calcularIndicadores((float) ($row['ingresos'] ?? 0), (float) ($row['gastos'] ?? 0), (int) ($row['cantidad'] ?? 0));
    }

    /** Cálculo puro (testeable sin BD). */
    public static function calcularIndicadores(float $ingresos, float $gastos, int $cantidad = 0): array
    {
        $ingresos = round($ingresos, 2);
        $gastos = round($gastos, 2);
        $resultado = round($ingresos - $gastos, 2);
        $porcentajeGastos = $ingresos > 0 ? round(($gastos / $ingresos) * 100, 2) : null;
        $margenNeto = $ingresos > 0 ? round(($resultado / $ingresos) * 100, 2) : null;

        return [
            'ingresos'          => $ingresos,
            'gastos'            => $gastos,
            'resultado'         => $resultado,
            'porcentaje_gastos' => $porcentajeGastos,
            'margen_neto'       => $margenNeto,
            'cantidad'          => $cantidad,
        ];
    }

    /** Totales mensuales (1..12) para gráficos de barras/líneas. */
    public static function resumenMensual(int $idEmpresa, int $anio): array
    {
        $rows = DB::all(
            "SELECT MONTH(fecha) AS mes,
                    SUM(CASE WHEN tipo = 'INGRESO' THEN monto ELSE 0 END) AS ingresos,
                    SUM(CASE WHEN tipo = 'GASTO'   THEN monto ELSE 0 END) AS gastos
             FROM transacciones
             WHERE id_empresa = ? AND YEAR(fecha) = ? AND estado = 1
             GROUP BY MONTH(fecha)",
            [$idEmpresa, $anio]
        );
        $mapa = [];
        foreach ($rows as $r) {
            $mapa[(int) $r['mes']] = ['ingresos' => round((float) $r['ingresos'], 2), 'gastos' => round((float) $r['gastos'], 2)];
        }
        $out = [];
        for ($m = 1; $m <= 12; $m++) {
            $ing = $mapa[$m]['ingresos'] ?? 0.0;
            $gas = $mapa[$m]['gastos'] ?? 0.0;
            $out[] = [
                'mes'       => $m,
                'label'     => mes_corto($m),
                'ingresos'  => $ing,
                'gastos'    => $gas,
                'resultado' => round($ing - $gas, 2),
            ];
        }
        return $out;
    }

    /** Totales agrupados por categoría para gráficos de dona y reportes. */
    public static function resumenPorCategoria(int $idEmpresa, array $f = [], ?string $tipo = null): array
    {
        $f['solo_activos'] = true;
        if ($tipo) {
            $f['tipo'] = $tipo;
        }
        [$where, $params] = self::filtros($idEmpresa, $f);
        return DB::all(
            "SELECT c.id_categoria, c.nombre, c.tipo, COUNT(*) AS movimientos, SUM(t.monto) AS total
             FROM transacciones t
             JOIN categorias c ON c.id_categoria = t.id_categoria
             WHERE $where
             GROUP BY c.id_categoria, c.nombre, c.tipo
             ORDER BY total DESC",
            $params
        );
    }

    public static function recientes(int $idEmpresa, int $limite = 8): array
    {
        return DB::all(
            "SELECT t.*, c.nombre AS categoria
             FROM transacciones t
             JOIN categorias c ON c.id_categoria = t.id_categoria
             WHERE t.id_empresa = ? AND t.estado = 1
             ORDER BY t.fecha DESC, t.id_transaccion DESC
             LIMIT $limite",
            [$idEmpresa]
        );
    }

    private static function filtros(int $idEmpresa, array $f): array
    {
        $where = ['t.id_empresa = :emp'];
        $params = ['emp' => $idEmpresa];

        if (!empty($f['solo_activos'])) {
            $where[] = 't.estado = 1';
        } elseif (isset($f['estado']) && $f['estado'] !== '' && $f['estado'] !== null) {
            $where[] = 't.estado = :estado';
            $params['estado'] = (int) $f['estado'];
        }
        if (!empty($f['tipo']) && in_array($f['tipo'], ['INGRESO', 'GASTO'], true)) {
            $where[] = 't.tipo = :tipo';
            $params['tipo'] = $f['tipo'];
        }
        if (!empty($f['id_categoria'])) {
            $where[] = 't.id_categoria = :cat';
            $params['cat'] = (int) $f['id_categoria'];
        }
        if (!empty($f['id_periodo'])) {
            $where[] = 't.id_periodo = :per';
            $params['per'] = (int) $f['id_periodo'];
        }
        if (!empty($f['desde'])) {
            $where[] = 't.fecha >= :desde';
            $params['desde'] = $f['desde'];
        }
        if (!empty($f['hasta'])) {
            $where[] = 't.fecha <= :hasta';
            $params['hasta'] = $f['hasta'];
        }
        if (!empty($f['metodo_pago'])) {
            $where[] = 't.metodo_pago = :metodo';
            $params['metodo'] = $f['metodo_pago'];
        }
        if (!empty($f['q'])) {
            $where[] = '(t.concepto LIKE :q OR t.numero_comprobante LIKE :q2 OR t.observaciones LIKE :q3)';
            $params['q'] = '%' . $f['q'] . '%';
            $params['q2'] = '%' . $f['q'] . '%';
            $params['q3'] = '%' . $f['q'] . '%';
        }
        return [implode(' AND ', $where), $params];
    }
}
