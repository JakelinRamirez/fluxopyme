<?php
declare(strict_types=1);

/**
 * Comparativo Presupuesto vs. Real (transacciones activas del período vinculadas a cuentas 4.* / 5.*).
 */
final class PresupuestoService
{
    public static function comparativo(int $idEmpresa, array $presupuesto): array
    {
        $idPres = (int) $presupuesto['id_presupuesto'];
        $idPeriodo = (int) $presupuesto['id_periodo'];

        $cuentas = Cuenta::deMovimiento($idEmpresa, [4, 5]);
        $matrizPres = Presupuesto::matriz($idPres);

        // Sumar transacciones reales agrupadas por cuenta contable (a través de categoría) y mes
        $realesRows = DB::all(
            'SELECT c.id_cuenta, MONTH(t.fecha) AS mes, SUM(t.monto) AS total
             FROM transacciones t
             JOIN categorias c ON c.id_categoria = t.id_categoria
             WHERE t.id_empresa = ? AND t.id_periodo = ? AND t.estado = 1 AND c.id_cuenta IS NOT NULL
             GROUP BY c.id_cuenta, MONTH(t.fecha)',
            [$idEmpresa, $idPeriodo]
        );
        $reales = [];
        foreach ($realesRows as $r) {
            $reales[(int) $r['id_cuenta']][(int) $r['mes']] = round((float) $r['total'], 2);
        }

        $filas = [];
        $totales = [
            'ingresos_pres' => 0.0, 'ingresos_real' => 0.0,
            'gastos_pres'   => 0.0, 'gastos_real'   => 0.0,
        ];
        $mensual = [];
        for ($m = 1; $m <= 12; $m++) {
            $mensual[$m] = ['mes' => $m, 'label' => mes_corto($m), 'pres_ing' => 0.0, 'real_ing' => 0.0, 'pres_gas' => 0.0, 'real_gas' => 0.0];
        }

        foreach ($cuentas as $c) {
            $idC = (int) $c['id_cuenta'];
            $presAnual = 0.0;
            $realAnual = 0.0;
            for ($m = 1; $m <= 12; $m++) {
                $p = (float) ($matrizPres[$idC][$m] ?? 0.0);
                $r = (float) ($reales[$idC][$m] ?? 0.0);
                $presAnual += $p;
                $realAnual += $r;
                if ((int) $c['grupo'] === 4) {
                    $mensual[$m]['pres_ing'] += $p;
                    $mensual[$m]['real_ing'] += $r;
                } else {
                    $mensual[$m]['pres_gas'] += $p;
                    $mensual[$m]['real_gas'] += $r;
                }
            }
            $presAnual = round($presAnual, 2);
            $realAnual = round($realAnual, 2);
            if ($presAnual == 0.0 && $realAnual == 0.0) {
                continue;
            }
            $var = round($realAnual - $presAnual, 2);
            $pctEj = $presAnual > 0 ? round(($realAnual / $presAnual) * 100, 2) : null;
            $esGasto = (int) $c['grupo'] === 5;
            $alerta = $esGasto && $presAnual > 0 && $realAnual > $presAnual;

            if ($esGasto) {
                $totales['gastos_pres'] = round($totales['gastos_pres'] + $presAnual, 2);
                $totales['gastos_real'] = round($totales['gastos_real'] + $realAnual, 2);
            } else {
                $totales['ingresos_pres'] = round($totales['ingresos_pres'] + $presAnual, 2);
                $totales['ingresos_real'] = round($totales['ingresos_real'] + $realAnual, 2);
            }

            $filas[] = [
                'id_cuenta'   => $idC,
                'codigo'      => $c['codigo'],
                'nombre'      => $c['nombre'],
                'grupo'       => (int) $c['grupo'],
                'presupuesto' => $presAnual,
                'real'        => $realAnual,
                'variacion'   => $var,
                'ejecucion'   => $pctEj,
                'alerta'      => $alerta,
            ];
        }

        $totales['resultado_pres'] = round($totales['ingresos_pres'] - $totales['gastos_pres'], 2);
        $totales['resultado_real'] = round($totales['ingresos_real'] - $totales['gastos_real'], 2);

        return [
            'filas'   => $filas,
            'totales' => $totales,
            'mensual' => array_values($mensual),
        ];
    }
}
