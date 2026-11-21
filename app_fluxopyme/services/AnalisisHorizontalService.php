<?php
declare(strict_types=1);

/**
 * Análisis Horizontal: compara dos períodos cuenta por cuenta,
 * calcula variación absoluta (Δ $) y porcentual (%) y clasifica tendencia.
 */
final class AnalisisHorizontalService
{
    public static function comparar(int $idEmpresa, int $idPeriodoBase, int $idPeriodoComp): array
    {
        $umbral = Parametro::get('umbral_estabilidad', 1.0);
        $bgBase = BalanceGeneralService::calcular($idEmpresa, $idPeriodoBase);
        $bgComp = BalanceGeneralService::calcular($idEmpresa, $idPeriodoComp);
        $erBase = EstadoResultadosService::calcular($idEmpresa, $idPeriodoBase);
        $erComp = EstadoResultadosService::calcular($idEmpresa, $idPeriodoComp);

        return self::compararEstados($bgBase, $bgComp, $erBase, $erComp, $umbral);
    }

    /** Cálculo puro (testeable sin BD). */
    public static function compararEstados(array $bgBase, array $bgComp, array $erBase, array $erComp, float $umbral = 1.0): array
    {
        $balance = [];
        foreach ([1, 2, 3] as $g) {
            $balance[$g] = [];
            foreach ($bgComp['grupos'][$g] ?? [] as $fComp) {
                $cod = $fComp['codigo'];
                $v0 = (float) ($bgBase['mapa_codigos'][$cod]['monto'] ?? 0.0);
                $v1 = (float) $fComp['monto'];
                if (abs($v0) < 0.01 && abs($v1) < 0.01 && $fComp['nivel'] > 2) {
                    continue;
                }
                $balance[$g][] = $fComp + self::variacion($v0, $v1, $umbral);
            }
        }

        $resultadosCuentas = [];
        foreach ($erComp['filas'] as $fComp) {
            $cod = $fComp['codigo'];
            $v0 = (float) ($erBase['mapa_codigos'][$cod]['monto'] ?? 0.0);
            $v1 = (float) $fComp['monto'];
            if (abs($v0) < 0.01 && abs($v1) < 0.01 && $fComp['nivel'] > 2) {
                continue;
            }
            $resultadosCuentas[] = $fComp + self::variacion($v0, $v1, $umbral);
        }

        $resumenEr = [
            ['nombre' => 'Ventas netas',              'k' => 'ventas_netas'],
            ['nombre' => 'Costo de ventas',           'k' => 'costo_ventas'],
            ['nombre' => 'Utilidad bruta',            'k' => 'utilidad_bruta', 'destacado' => true],
            ['nombre' => 'Gastos de operación',       'k' => 'gastos_operacion'],
            ['nombre' => 'Utilidad operativa',        'k' => 'utilidad_operativa', 'destacado' => true],
            ['nombre' => 'Otros ingresos',            'k' => 'otros_ingresos'],
            ['nombre' => 'Gastos financieros y otros','k' => 'gastos_otros'],
            ['nombre' => 'Utilidad antes de impuestos','k' => 'utilidad_antes_impuestos', 'destacado' => true],
            ['nombre' => 'Reserva legal',             'k' => 'reserva_legal'],
            ['nombre' => 'Impuesto sobre la renta',   'k' => 'isr'],
            ['nombre' => 'Utilidad neta',             'k' => 'utilidad_neta', 'destacado' => true],
        ];
        $erResumen = [];
        foreach ($resumenEr as $item) {
            $erResumen[] = [
                'nombre'    => $item['nombre'],
                'destacado' => !empty($item['destacado']),
            ] + self::variacion((float) $erBase[$item['k']], (float) $erComp[$item['k']], $umbral);
        }

        return [
            'umbral'             => $umbral,
            'balance'            => $balance,
            'resultados_resumen' => $erResumen,
            'resultados_cuentas' => $resultadosCuentas,
            'totales'            => [
                'activo'     => self::variacion($bgBase['total_activo'], $bgComp['total_activo'], $umbral),
                'pasivo'     => self::variacion($bgBase['total_pasivo'], $bgComp['total_pasivo'], $umbral),
                'patrimonio' => self::variacion($bgBase['total_patrimonio'], $bgComp['total_patrimonio'], $umbral),
            ],
        ];
    }

    public static function variacion(float $base, float $actual, float $umbral = 1.0): array
    {
        $delta = round($actual - $base, 2);
        $pct = abs($base) >= 0.01 ? round(($delta / abs($base)) * 100, 2) : null;

        if ($pct === null) {
            if (abs($delta) < 0.01) {
                $estado = 'Estable';
                $clase = 'secondary';
                $icono = 'bi-dash-circle';
            } elseif ($delta > 0) {
                $estado = 'Aumento';
                $clase = 'success';
                $icono = 'bi-arrow-up-circle';
            } else {
                $estado = 'Disminución';
                $clase = 'danger';
                $icono = 'bi-arrow-down-circle';
            }
        } elseif ($pct > $umbral) {
            $estado = 'Aumento';
            $clase = 'success';
            $icono = 'bi-arrow-up-circle';
        } elseif ($pct < -$umbral) {
            $estado = 'Disminución';
            $clase = 'danger';
            $icono = 'bi-arrow-down-circle';
        } else {
            $estado = 'Estable';
            $clase = 'secondary';
            $icono = 'bi-dash-circle';
        }

        return [
            'base'      => round($base, 2),
            'actual'    => round($actual, 2),
            'delta'     => $delta,
            'pct'       => $pct,
            'estado'    => $estado,
            'clase'     => $clase,
            'icono'     => $icono,
        ];
    }
}
