<?php
declare(strict_types=1);

/**
 * Planillas mensuales, su detalle por empleado (incluyendo Aguinaldo y Quincena 25)
 * y contabilización automática en Gastos al aprobar.
 */
final class Planilla
{
    public static function listar(int $idEmpresa): array
    {
        return DB::all(
            'SELECT p.id_planilla, p.id_empresa, p.anio, p.mes, p.estado, p.contabilizada,
                    p.id_usuario, p.created_at, p.aprobada_at,
                    u.nombre AS usuario,
                    COUNT(d.id_detalle) AS empleados,
                    COALESCE(SUM(d.salario), 0) AS total_salario,
                    COALESCE(SUM(d.aguinaldo), 0) AS total_aguinaldo,
                    COALESCE(SUM(d.quincena25), 0) AS total_quincena25,
                    COALESCE(SUM(d.liquido), 0) AS total_liquido,
                    COALESCE(SUM(d.isss_patronal + d.afp_patronal + d.insaforp), 0) AS total_patronal
             FROM planillas p
             JOIN usuarios u ON u.id_usuario = p.id_usuario
             LEFT JOIN planilla_detalle d ON d.id_planilla = p.id_planilla
             WHERE p.id_empresa = ?
             GROUP BY p.id_planilla, p.id_empresa, p.anio, p.mes, p.estado, p.contabilizada,
                      p.id_usuario, p.created_at, p.aprobada_at, u.nombre
             ORDER BY p.anio DESC, p.mes DESC',
            [$idEmpresa]
        );
    }

    public static function find(int $id, int $idEmpresa): ?array
    {
        return DB::one(
            'SELECT p.*, u.nombre AS usuario FROM planillas p JOIN usuarios u ON u.id_usuario = p.id_usuario
             WHERE p.id_planilla = ? AND p.id_empresa = ?',
            [$id, $idEmpresa]
        );
    }

    public static function existe(int $idEmpresa, int $anio, int $mes): bool
    {
        return (int) DB::value('SELECT COUNT(*) FROM planillas WHERE id_empresa = ? AND anio = ? AND mes = ?', [$idEmpresa, $anio, $mes]) > 0;
    }

    public static function detalle(int $idPlanilla): array
    {
        return DB::all(
            'SELECT d.*, e.nombres, e.apellidos, e.dui, e.cargo, e.departamento, e.fecha_ingreso
             FROM planilla_detalle d
             JOIN empleados e ON e.id_empleado = d.id_empleado
             WHERE d.id_planilla = ?
             ORDER BY e.apellidos, e.nombres',
            [$idPlanilla]
        );
    }

    public static function crearConDetalle(int $idEmpresa, int $anio, int $mes, int $idUsuario, array $lineas): int
    {
        return DB::transaction(function () use ($idEmpresa, $anio, $mes, $idUsuario, $lineas): int {
            $id = DB::insert('planillas', [
                'id_empresa'    => $idEmpresa,
                'anio'          => $anio,
                'mes'           => $mes,
                'estado'        => 'BORRADOR',
                'contabilizada' => 0,
                'id_usuario'    => $idUsuario,
            ]);
            foreach ($lineas as $l) {
                DB::insert('planilla_detalle', [
                    'id_planilla'   => $id,
                    'id_empleado'   => $l['id_empleado'],
                    'salario'       => $l['salario'],
                    'aguinaldo'     => $l['aguinaldo'] ?? 0.0,
                    'quincena25'    => $l['quincena25'] ?? 0.0,
                    'isss_laboral'  => $l['isss_laboral'],
                    'afp_laboral'   => $l['afp_laboral'],
                    'renta'         => $l['renta'],
                    'liquido'       => $l['liquido'],
                    'isss_patronal' => $l['isss_patronal'],
                    'afp_patronal'  => $l['afp_patronal'],
                    'insaforp'      => $l['insaforp'],
                ]);
            }
            return $id;
        });
    }

    /**
     * Aprueba la planilla y, si el período fiscal de ese año está ABIERTO,
     * registra automáticamente el costo total en transacciones (Gastos):
     *   - Sueldos administrativos (Admin + Operaciones, incl. Aguinaldo / Quincena 25)
     *   - Sueldos y comisiones de ventas (Ventas, incl. Aguinaldo / Quincena 25)
     *   - Aportes patronales (ISSS + AFP + INSAFORP)
     *
     * @return array{contabilizada: bool, total_gastos: float, movimientos: int, motivo: string}
     */
    public static function aprobar(int $id, int $idEmpresa, ?int $idUsuario = null, bool $registrarGastos = true): array
    {
        $planilla = self::find($id, $idEmpresa);
        if (!$planilla || $planilla['estado'] !== 'BORRADOR') {
            return ['contabilizada' => false, 'total_gastos' => 0.0, 'movimientos' => 0, 'motivo' => 'La planilla ya fue aprobada.'];
        }

        return DB::transaction(function () use ($id, $idEmpresa, $planilla, $idUsuario, $registrarGastos): array {
            DB::exec("UPDATE planillas SET estado = 'APROBADA', aprobada_at = NOW() WHERE id_planilla = ? AND id_empresa = ?", [$id, $idEmpresa]);

            if (!$registrarGastos) {
                return ['contabilizada' => false, 'total_gastos' => 0.0, 'movimientos' => 0, 'motivo' => 'Sin contabilización automática.'];
            }

            $anio = (int) $planilla['anio'];
            $mes  = (int) $planilla['mes'];
            $ultimoDia = (int) date('t', strtotime(sprintf('%04d-%02d-01', $anio, $mes)));
            $fechaGasto = sprintf('%04d-%02d-%02d', $anio, $mes, min(28, $ultimoDia));
            $periodo = Periodo::abiertoParaFecha($idEmpresa, $fechaGasto);
            if (!$periodo) {
                return ['contabilizada' => false, 'total_gastos' => 0.0, 'movimientos' => 0, 'motivo' => "El período fiscal $anio está cerrado o no existe."];
            }

            $detalle = self::detalle($id);
            $sueldosAdmin = 0.0;
            $sueldosVentas = 0.0;
            $aportesPat = 0.0;
            $totAgui = 0.0;
            $totQ25  = 0.0;

            foreach ($detalle as $d) {
                $bruto = (float) $d['salario'] + (float) $d['aguinaldo'] + (float) $d['quincena25'];
                $totAgui += (float) $d['aguinaldo'];
                $totQ25  += (float) $d['quincena25'];
                if ($d['departamento'] === 'VENTAS') {
                    $sueldosVentas += $bruto;
                } else {
                    $sueldosAdmin += $bruto;
                }
                $aportesPat += (float) $d['isss_patronal'] + (float) $d['afp_patronal'] + (float) $d['insaforp'];
            }

            $sueldosAdmin  = round($sueldosAdmin, 2);
            $sueldosVentas = round($sueldosVentas, 2);
            $aportesPat    = round($aportesPat, 2);

            $extra = '';
            if ($totAgui > 0) $extra = ' + Aguinaldo';
            if ($totQ25 > 0)  $extra .= ' + Quincena 25';
            $mesNom = mes_nombre($mes);
            $compBase = sprintf('PLAN-%04d-%02d', $anio, $mes);
            $uid = $idUsuario ?? Auth::id() ?? (int) $planilla['id_usuario'];

            // Evitar duplicados si ya existiera comprobante de esta planilla
            $yaExiste = (int) DB::value(
                'SELECT COUNT(*) FROM transacciones WHERE id_empresa = ? AND numero_comprobante LIKE ? AND estado = 1',
                [$idEmpresa, $compBase . '%']
            );
            if ($yaExiste > 0) {
                DB::exec('UPDATE planillas SET contabilizada = 1 WHERE id_planilla = ?', [$id]);
                return ['contabilizada' => true, 'total_gastos' => 0.0, 'movimientos' => 0, 'motivo' => 'Los gastos ya estaban registrados.'];
            }

            // Buscar categorías por cuenta contable (5.2.01.01, 5.2.02.01, 5.2.01.02) o fallback a primera categoría de gasto
            $catAdmin  = self::buscarCategoriaGasto($idEmpresa, '5.2.01.01', 'Sueldos administrativos');
            $catVentas = self::buscarCategoriaGasto($idEmpresa, '5.2.02.01', 'Sueldos y comisiones de ventas');
            $catPat    = self::buscarCategoriaGasto($idEmpresa, '5.2.01.02', 'Aportes patronales');

            $movs = 0;
            $total = 0.0;
            $registros = [
                [$catAdmin,  $sueldosAdmin,  "$compBase-ADM", "Planilla salarios administrativos/op.$extra — $mesNom $anio"],
                [$catVentas, $sueldosVentas, "$compBase-VTA", "Planilla salarios ventas$extra — $mesNom $anio"],
                [$catPat,    $aportesPat,    "$compBase-PAT", "Aportes patronales (ISSS, AFP, INSAFORP) — $mesNom $anio"],
            ];
            foreach ($registros as [$idCat, $monto, $comp, $concepto]) {
                if ($monto > 0 && $idCat > 0) {
                    Transaccion::crear([
                        'id_empresa'         => $idEmpresa,
                        'id_periodo'         => (int) $periodo['id_periodo'],
                        'id_categoria'       => $idCat,
                        'id_usuario'         => $uid,
                        'tipo'               => 'GASTO',
                        'monto'              => $monto,
                        'fecha'              => $fechaGasto,
                        'tipo_comprobante'   => 'RECIBO',
                        'numero_comprobante' => $comp,
                        'metodo_pago'        => 'TRANSFERENCIA',
                        'concepto'           => $concepto,
                        'observaciones'      => "Generado automáticamente al aprobar Planilla #$id",
                    ]);
                    $movs++;
                    $total += $monto;
                }
            }

            DB::exec('UPDATE planillas SET contabilizada = 1 WHERE id_planilla = ?', [$id]);
            return ['contabilizada' => true, 'total_gastos' => round($total, 2), 'movimientos' => $movs, 'motivo' => ''];
        });
    }

    private static function buscarCategoriaGasto(int $idEmpresa, string $codigoCuenta, string $nombrePreferido): int
    {
        $id = DB::value(
            "SELECT c.id_categoria FROM categorias c
             JOIN cuentas_contables cc ON cc.id_cuenta = c.id_cuenta
             WHERE c.id_empresa = ? AND c.tipo = 'GASTO' AND c.estado = 1 AND cc.codigo = ? LIMIT 1",
            [$idEmpresa, $codigoCuenta]
        );
        if ($id) return (int) $id;

        $id = DB::value(
            "SELECT id_categoria FROM categorias WHERE id_empresa = ? AND tipo = 'GASTO' AND estado = 1 AND nombre = ? LIMIT 1",
            [$idEmpresa, $nombrePreferido]
        );
        if ($id) return (int) $id;

        return (int) (DB::value("SELECT id_categoria FROM categorias WHERE id_empresa = ? AND tipo = 'GASTO' AND estado = 1 ORDER BY id_categoria LIMIT 1", [$idEmpresa]) ?: 0);
    }

    public static function eliminarBorrador(int $id, int $idEmpresa): bool
    {
        return DB::exec("DELETE FROM planillas WHERE id_planilla = ? AND id_empresa = ? AND estado = 'BORRADOR'", [$id, $idEmpresa]) > 0;
    }
}
