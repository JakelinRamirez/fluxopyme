<?php
declare(strict_types=1);

/**
 * Proyecciones financieras (1–5 años): método por % de crecimiento o tendencia lineal
 * (mínimos cuadrados) con tres escenarios: pesimista, base y optimista.
 */
final class ProyeccionService
{
    public static function calcular(int $idEmpresa, array $proyeccion): array
    {
        $periodos = Periodo::listar($idEmpresa);
        usort($periodos, fn($a, $b) => (int) $a['anio'] <=> (int) $b['anio']);

        $historico = [];
        foreach ($periodos as $p) {
            $anio = (int) $p['anio'];
            if ($anio > (int) $proyeccion['anio_base']) {
                continue;
            }
            $er = EstadoResultadosService::calcular($idEmpresa, (int) $p['id_periodo']);
            if ($er['tiene_datos']) {
                $historico[] = [
                    'anio'            => $anio,
                    'ventas'          => $er['ventas_netas'],
                    'costo_ventas'    => $er['costo_ventas'],
                    'gastos_operacion'=> $er['gastos_operacion'],
                    'utilidad_neta'   => $er['utilidad_neta'],
                ];
            }
        }

        return self::proyectarDesdeHistorico(
            $historico,
            (int) $proyeccion['anio_base'],
            (int) $proyeccion['periodos'],
            (string) $proyeccion['metodo'],
            (float) $proyeccion['tasa_crecimiento'],
            (float) $proyeccion['variacion_escenario'],
            [
                'isr_reducida' => Parametro::get('isr_tasa_reducida', 25.0),
                'isr_general'  => Parametro::get('isr_tasa_general', 30.0),
                'isr_limite'   => Parametro::get('isr_limite_reducida', 150000.0),
                'reserva_pct'  => Parametro::get('reserva_legal', 7.0),
            ]
        );
    }

    /** Cálculo puro (testeable sin BD). */
    public static function proyectarDesdeHistorico(
        array $historico,
        int $anioBase,
        int $nPeriodos,
        string $metodo,
        float $tasaCrecimiento,
        float $variacionEscenario = 5.0,
        array $impuestos = []
    ): array {
        $impuestos += ['isr_reducida' => 25.0, 'isr_general' => 30.0, 'isr_limite' => 150000.0, 'reserva_pct' => 7.0];

        // Buscar registro base
        $base = null;
        foreach ($historico as $h) {
            if ((int) $h['anio'] === $anioBase) {
                $base = $h;
            }
        }
        if ($base === null && $historico) {
            $base = end($historico);
            $anioBase = (int) $base['anio'];
        }
        if ($base === null) {
            return ['historico' => [], 'escenarios' => [], 'metodo_efectivo' => $metodo, 'sin_datos' => true];
        }

        $usarTendencia = ($metodo === 'TENDENCIA' && count($historico) >= 2);
        $metodoEfectivo = $usarTendencia ? 'TENDENCIA' : 'PORCENTAJE';

        // Calcular pendientes lineales si aplica
        $regVentas = $usarTendencia ? self::regresionLineal($historico, 'ventas') : null;
        $regCosto  = $usarTendencia ? self::regresionLineal($historico, 'costo_ventas') : null;
        $regGastos = $usarTendencia ? self::regresionLineal($historico, 'gastos_operacion') : null;

        $escenariosDef = [
            'pesimista' => ['label' => 'Pesimista', 'ajuste' => -$variacionEscenario],
            'base'      => ['label' => 'Base',      'ajuste' => 0.0],
            'optimista' => ['label' => 'Optimista', 'ajuste' => +$variacionEscenario],
        ];

        $escenarios = [];
        foreach ($escenariosDef as $clave => $def) {
            $filas = [];
            $vAnt = (float) $base['ventas'];
            $cAnt = (float) $base['costo_ventas'];
            $gAnt = (float) $base['gastos_operacion'];

            for ($i = 1; $i <= $nPeriodos; $i++) {
                $anio = $anioBase + $i;
                if ($usarTendencia) {
                    $factorEsc = 1 + ($def['ajuste'] / 100);
                    $ventas = max(0.0, round(($regVentas['a'] + $regVentas['b'] * $anio) * $factorEsc, 2));
                    $costo  = max(0.0, round(($regCosto['a'] + $regCosto['b'] * $anio) * (1 + ($def['ajuste'] * 0.5 / 100)), 2));
                    $gastos = max(0.0, round(($regGastos['a'] + $regGastos['b'] * $anio), 2));
                } else {
                    $gVentas = ($tasaCrecimiento + $def['ajuste']) / 100;
                    $gCostos = ($tasaCrecimiento + ($def['ajuste'] * 0.5)) / 100;
                    $gOp     = max(-0.2, ($tasaCrecimiento * 0.6) / 100);
                    $ventas = max(0.0, round($vAnt * (1 + $gVentas), 2));
                    $costo  = max(0.0, round($cAnt * (1 + $gCostos), 2));
                    $gastos = max(0.0, round($gAnt * (1 + $gOp), 2));
                    $vAnt = $ventas;
                    $cAnt = $costo;
                    $gAnt = $gastos;
                }

                $ub = round($ventas - $costo, 2);
                $uo = round($ub - $gastos, 2);
                $reserva = $uo > 0 ? round($uo * ($impuestos['reserva_pct'] / 100), 2) : 0.0;
                $baseIsr = max(0.0, $uo - $reserva);
                $tasaIsr = $ventas <= $impuestos['isr_limite'] ? $impuestos['isr_reducida'] : $impuestos['isr_general'];
                $isr = $baseIsr > 0 ? round($baseIsr * ($tasaIsr / 100), 2) : 0.0;
                $un = round($uo - $reserva - $isr, 2);

                $filas[] = [
                    'anio'            => $anio,
                    'ventas'          => $ventas,
                    'costo_ventas'    => $costo,
                    'utilidad_bruta'  => $ub,
                    'gastos_operacion'=> $gastos,
                    'utilidad_operativa' => $uo,
                    'impuestos_y_res' => round($reserva + $isr, 2),
                    'utilidad_neta'   => $un,
                ];
            }
            $escenarios[$clave] = ['label' => $def['label'], 'ajuste' => $def['ajuste'], 'filas' => $filas];
        }

        return [
            'historico'       => $historico,
            'base'            => $base,
            'metodo_efectivo' => $metodoEfectivo,
            'escenarios'      => $escenarios,
            'sin_datos'       => false,
        ];
    }

    /** Mínimos cuadrados ordinarios: y = a + b*x */
    public static function regresionLineal(array $historico, string $campo): array
    {
        $n = count($historico);
        $sumX = 0.0; $sumY = 0.0; $sumXY = 0.0; $sumX2 = 0.0;
        foreach ($historico as $h) {
            $x = (float) $h['anio'];
            $y = (float) $h[$campo];
            $sumX += $x;
            $sumY += $y;
            $sumXY += $x * $y;
            $sumX2 += $x * $x;
        }
        $den = ($n * $sumX2) - ($sumX * $sumX);
        $b = abs($den) < 1e-9 ? 0.0 : (($n * $sumXY) - ($sumX * $sumY)) / $den;
        $a = ($sumY / $n) - ($b * ($sumX / $n));
        return ['a' => $a, 'b' => $b];
    }
}
