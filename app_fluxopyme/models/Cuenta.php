<?php
declare(strict_types=1);

/**
 * Catálogo de cuentas jerárquico (1 Activo, 2 Pasivo, 3 Patrimonio, 4 Ingresos, 5 Costos/Gastos).
 */
final class Cuenta
{
    public const GRUPOS = [
        1 => ['nombre' => 'Activos',         'naturaleza' => 'DEUDORA'],
        2 => ['nombre' => 'Pasivos',         'naturaleza' => 'ACREEDORA'],
        3 => ['nombre' => 'Patrimonio',      'naturaleza' => 'ACREEDORA'],
        4 => ['nombre' => 'Ingresos/Ventas', 'naturaleza' => 'ACREEDORA'],
        5 => ['nombre' => 'Costos y Gastos', 'naturaleza' => 'DEUDORA'],
    ];

    public const RUBROS = [
        ''                   => 'Ninguno (hereda de cuenta padre)',
        'ACTIVO_CORRIENTE'   => 'Activo corriente',
        'CXC'                => 'Cuentas por cobrar',
        'INVENTARIO'         => 'Inventarios',
        'PASIVO_CORRIENTE'   => 'Pasivo corriente',
        'RESERVA_LEGAL'      => 'Reserva legal',
        'UTILIDAD_EJERCICIO' => 'Utilidad del ejercicio',
        'VENTAS'             => 'Ingresos de operación / Ventas',
        'OTROS_INGRESOS'     => 'Otros ingresos',
        'COSTO_VENTAS'       => 'Costo de ventas',
        'GASTO_OPERACION'    => 'Gastos de operación',
        'GASTO_OTROS'        => 'Gastos financieros y otros',
    ];

    public static function listar(int $idEmpresa, ?int $grupo = null, bool $soloActivas = false): array
    {
        $sql = 'SELECT * FROM cuentas_contables WHERE id_empresa = :emp';
        $params = ['emp' => $idEmpresa];
        if ($grupo !== null && $grupo >= 1 && $grupo <= 5) {
            $sql .= ' AND grupo = :grupo';
            $params['grupo'] = $grupo;
        }
        if ($soloActivas) {
            $sql .= ' AND estado = 1';
        }
        $rows = DB::all($sql, $params);
        usort($rows, fn($a, $b) => self::compararCodigos($a['codigo'], $b['codigo']));
        return $rows;
    }

    public static function find(int $idCuenta, int $idEmpresa): ?array
    {
        return DB::one('SELECT * FROM cuentas_contables WHERE id_cuenta = ? AND id_empresa = ?', [$idCuenta, $idEmpresa]);
    }

    public static function porCodigo(int $idEmpresa, string $codigo, ?int $excluirId = null): ?array
    {
        if ($excluirId !== null) {
            return DB::one('SELECT * FROM cuentas_contables WHERE id_empresa = ? AND codigo = ? AND id_cuenta <> ?', [$idEmpresa, $codigo, $excluirId]);
        }
        return DB::one('SELECT * FROM cuentas_contables WHERE id_empresa = ? AND codigo = ?', [$idEmpresa, $codigo]);
    }

    /** Cuentas de movimiento (hojas) activas, filtrables por grupos (ej. [4, 5]). */
    public static function deMovimiento(int $idEmpresa, array $grupos = []): array
    {
        $sql = 'SELECT * FROM cuentas_contables WHERE id_empresa = ? AND acepta_movimiento = 1 AND estado = 1';
        $params = [$idEmpresa];
        if ($grupos) {
            $in = implode(',', array_fill(0, count($grupos), '?'));
            $sql .= " AND grupo IN ($in)";
            $params = array_merge($params, array_map('intval', $grupos));
        }
        $rows = DB::all($sql, $params);
        usort($rows, fn($a, $b) => self::compararCodigos($a['codigo'], $b['codigo']));
        return $rows;
    }

    /** Cuentas agrupadoras (posibles padres). */
    public static function agrupadoras(int $idEmpresa): array
    {
        $rows = DB::all('SELECT * FROM cuentas_contables WHERE id_empresa = ? AND acepta_movimiento = 0 AND estado = 1', [$idEmpresa]);
        usort($rows, fn($a, $b) => self::compararCodigos($a['codigo'], $b['codigo']));
        return $rows;
    }

    public static function crear(array $data): int
    {
        return DB::insert('cuentas_contables', $data);
    }

    public static function actualizar(int $idCuenta, int $idEmpresa, array $data): void
    {
        DB::update('cuentas_contables', $data, 'id_cuenta = :id AND id_empresa = :emp', ['id' => $idCuenta, 'emp' => $idEmpresa]);
    }

    public static function tieneHijosActivos(int $idCuenta): bool
    {
        return (int) DB::value('SELECT COUNT(*) FROM cuentas_contables WHERE id_padre = ? AND estado = 1', [$idCuenta]) > 0;
    }

    public static function tieneSaldos(int $idCuenta): bool
    {
        return (int) DB::value('SELECT COUNT(*) FROM saldos_cuenta WHERE id_cuenta = ? AND saldo <> 0', [$idCuenta]) > 0;
    }

    /** Extrae el código padre: "1.1.01" -> "1.1", "1" -> null. */
    public static function codigoPadre(string $codigo): ?string
    {
        $pos = strrpos($codigo, '.');
        return $pos === false ? null : substr($codigo, 0, $pos);
    }

    /** Comparación natural de códigos contables (1.2 < 1.10). */
    public static function compararCodigos(string $a, string $b): int
    {
        $pa = explode('.', $a);
        $pb = explode('.', $b);
        $max = max(count($pa), count($pb));
        for ($i = 0; $i < $max; $i++) {
            if (!isset($pa[$i])) return -1;
            if (!isset($pb[$i])) return 1;
            $cmp = (int) $pa[$i] <=> (int) $pb[$i];
            if ($cmp !== 0) return $cmp;
        }
        return 0;
    }

    /**
     * Signo con el que la cuenta aporta al total de su grupo.
     * Las contra-cuentas (p. ej. depreciación acumulada ACREEDORA dentro de Activo DEUDOR,
     * o devoluciones sobre ventas DEUDORA dentro de Ingresos ACREEDOR) restan (-1).
     */
    public static function signoEnGrupo(array $cuenta): int
    {
        $natGrupo = self::GRUPOS[(int) $cuenta['grupo']]['naturaleza'] ?? 'DEUDORA';
        return ($cuenta['naturaleza'] === $natGrupo) ? 1 : -1;
    }
}
