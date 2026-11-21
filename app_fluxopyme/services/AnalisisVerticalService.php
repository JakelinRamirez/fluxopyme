<?php
declare(strict_types=1);

/**
 * Análisis Vertical: peso porcentual de cada cuenta sobre el total de su grupo
 * (Activos, Pasivos y Patrimonio) y, en el Estado de Resultados, sobre ventas netas.
 */
final class AnalisisVerticalService
{
    public static function calcular(int $idEmpresa, int $idPeriodo): array
    {
        $bg = BalanceGeneralService::calcular($idEmpresa, $idPeriodo);
        $er = EstadoResultadosService::calcular($idEmpresa, $idPeriodo);
        return self::calcularDesdeEstados($bg, $er);
    }

    /** Cálculo puro (testeable sin BD). */
    public static function calcularDesdeEstados(array $bg, array $er): array
    {
        $basesGrupo = [
            1 => $bg['total_activo'],
            2 => $bg['total_pasivo'],
            3 => $bg['total_patrimonio'],
        ];
        $balance = [];
        foreach ([1, 2, 3] as $g) {
            $base = (float) $basesGrupo[$g];
            $balance[$g] = [];
            foreach ($bg['grupos'][$g] ?? [] as $f) {
                $peso = abs($base) >= 0.01 ? round(($f['monto'] / $base) * 100, 2) : null;
                $balance[$g][] = $f + ['peso' => $peso];
            }
        }

        $ventas = (float) $er['ventas_netas'];
        $erLineas = [
            ['nombre' => 'Ventas netas',               'monto' => $er['ventas_netas'],             'destacado' => true],
            ['nombre' => 'Costo de ventas',            'monto' => $er['costo_ventas'],             'destacado' => false],
            ['nombre' => 'Utilidad bruta',             'monto' => $er['utilidad_bruta'],           'destacado' => true],
            ['nombre' => 'Gastos de operación',        'monto' => $er['gastos_operacion'],         'destacado' => false],
            ['nombre' => 'Utilidad operativa',         'monto' => $er['utilidad_operativa'],       'destacado' => true],
            ['nombre' => 'Otros ingresos',             'monto' => $er['otros_ingresos'],           'destacado' => false],
            ['nombre' => 'Gastos financieros y otros', 'monto' => $er['gastos_otros'],             'destacado' => false],
            ['nombre' => 'Utilidad antes de impuestos','monto' => $er['utilidad_antes_impuestos'], 'destacado' => true],
            ['nombre' => 'Reserva legal',              'monto' => $er['reserva_legal'],            'destacado' => false],
            ['nombre' => 'Impuesto sobre la renta',    'monto' => $er['isr'],                      'destacado' => false],
            ['nombre' => 'Utilidad neta',              'monto' => $er['utilidad_neta'],            'destacado' => true],
        ];
        foreach ($erLineas as &$l) {
            $l['peso'] = abs($ventas) >= 0.01 ? round(($l['monto'] / $ventas) * 100, 2) : null;
        }
        unset($l);

        $erCuentas = [];
        foreach ($er['filas'] as $f) {
            $peso = abs($ventas) >= 0.01 ? round(($f['monto'] / $ventas) * 100, 2) : null;
            $erCuentas[] = $f + ['peso' => $peso];
        }

        return [
            'balance'    => $balance,
            'bases'      => $basesGrupo,
            'er_resumen' => $erLineas,
            'er_cuentas' => $erCuentas,
            'ventas'     => $ventas,
        ];
    }
}
