<?php
declare(strict_types=1);

/**
 * Estado de Resultados (NIIF para las PYMES / El Salvador):
 * Ventas netas → Utilidad bruta → Utilidad operativa → Utilidad antes de impuestos →
 * Reserva legal (opcional) → ISR → Utilidad neta.
 */
final class EstadoResultadosService
{
    public static function calcular(int $idEmpresa, int $idPeriodo): array
    {
        $empresa = Empresa::find($idEmpresa);
        $cuentas = Cuenta::listar($idEmpresa);
        $saldos = Saldo::mapaPorPeriodo($idPeriodo);
        $params = [
            'reserva_legal_pct'     => Parametro::get('reserva_legal', 7.0),
            'reserva_legal_tope'    => Parametro::get('reserva_legal_tope', 20.0),
            'isr_tasa_general'      => Parametro::get('isr_tasa_general', 30.0),
            'isr_tasa_reducida'     => Parametro::get('isr_tasa_reducida', 25.0),
            'isr_limite_reducida'   => Parametro::get('isr_limite_reducida', 150000.0),
            'aplica_reserva_legal'  => (int) ($empresa['aplica_reserva_legal'] ?? 1) === 1,
            'capital_social'        => (float) ($empresa['capital_social'] ?? 0.0),
        ];
        return self::calcularDesdeDatos($cuentas, $saldos, $params);
    }

    /** Cálculo puro (testeable sin BD). */
    public static function calcularDesdeDatos(array $cuentas, array $saldos, array $params = []): array
    {
        $params += [
            'reserva_legal_pct'     => 7.0,
            'reserva_legal_tope'    => 20.0,
            'isr_tasa_general'      => 30.0,
            'isr_tasa_reducida'     => 25.0,
            'isr_limite_reducida'   => 150000.0,
            'aplica_reserva_legal'  => true,
            'capital_social'        => 0.0,
        ];

        $porId = [];
        $hijos = [];
        foreach ($cuentas as $c) {
            $g = (int) $c['grupo'];
            if ($g !== 4 && $g !== 5) {
                continue;
            }
            $id = (int) $c['id_cuenta'];
            $porId[$id] = $c;
            $padre = $c['id_padre'] !== null ? (int) $c['id_padre'] : 0;
            $hijos[$padre][] = $id;
        }

        $totales = [];
        $acumular = static function (int $id) use (&$acumular, &$totales, $porId, $hijos, $saldos): float {
            if (isset($totales[$id])) {
                return $totales[$id];
            }
            $c = $porId[$id];
            if ((int) $c['acepta_movimiento'] === 1) {
                $bruto = (float) ($saldos[$id] ?? 0.0);
                return $totales[$id] = round($bruto * Cuenta::signoEnGrupo($c), 2);
            }
            $suma = 0.0;
            foreach ($hijos[$id] ?? [] as $idHijo) {
                $suma += $acumular($idHijo);
            }
            return $totales[$id] = round($suma, 2);
        };
        foreach (array_keys($porId) as $id) {
            $acumular($id);
        }

        $filas = [];
        $rubros = [
            'VENTAS'          => 0.0,
            'OTROS_INGRESOS'  => 0.0,
            'COSTO_VENTAS'    => 0.0,
            'GASTO_OPERACION' => 0.0,
            'GASTO_OTROS'     => 0.0,
        ];
        foreach ($cuentas as $c) {
            $g = (int) $c['grupo'];
            if ($g !== 4 && $g !== 5) {
                continue;
            }
            $id = (int) $c['id_cuenta'];
            $monto = $totales[$id] ?? 0.0;
            $filas[$c['codigo']] = [
                'id_cuenta'         => $id,
                'codigo'            => $c['codigo'],
                'nombre'            => $c['nombre'],
                'nivel'             => (int) $c['nivel'],
                'grupo'             => $g,
                'rubro'             => $c['rubro'],
                'acepta_movimiento' => (int) $c['acepta_movimiento'],
                'contra'            => Cuenta::signoEnGrupo($c) === -1,
                'monto'             => $monto,
            ];
            if (!empty($c['rubro']) && array_key_exists($c['rubro'], $rubros)) {
                $rubros[$c['rubro']] = round($rubros[$c['rubro']] + $monto, 2);
            }
        }

        $ventas = $rubros['VENTAS'];
        $otrosIngresos = $rubros['OTROS_INGRESOS'];
        $costoVentas = $rubros['COSTO_VENTAS'];
        $gastosOperacion = $rubros['GASTO_OPERACION'];
        $gastosOtros = $rubros['GASTO_OTROS'];

        $utilidadBruta = round($ventas - $costoVentas, 2);
        $utilidadOperativa = round($utilidadBruta - $gastosOperacion, 2);
        $utilidadAntesImp = round($utilidadOperativa + $otrosIngresos - $gastosOtros, 2);

        // Reserva legal (Código de Comercio art. 123: 7% hasta 20% del capital social)
        $reservaLegal = 0.0;
        if ($params['aplica_reserva_legal'] && $utilidadAntesImp > 0) {
            $reservaLegal = round($utilidadAntesImp * ($params['reserva_legal_pct'] / 100), 2);
            if ($params['capital_social'] > 0) {
                $tope = round($params['capital_social'] * ($params['reserva_legal_tope'] / 100), 2);
                $reservaLegal = min($reservaLegal, $tope);
            }
        }

        // ISR personas jurídicas (LISR art. 41: 25% si ingresos/renta <= $150,000, si no 30%)
        $baseImponible = max(0.0, round($utilidadAntesImp - $reservaLegal, 2));
        $ingresosTotales = round($ventas + $otrosIngresos, 2);
        $tasaIsr = ($ingresosTotales <= $params['isr_limite_reducida'])
            ? (float) $params['isr_tasa_reducida']
            : (float) $params['isr_tasa_general'];
        $isr = $baseImponible > 0 ? round($baseImponible * ($tasaIsr / 100), 2) : 0.0;
        $utilidadNeta = round($utilidadAntesImp - $reservaLegal - $isr, 2);

        $gastosTotales = round($costoVentas + $gastosOperacion + $gastosOtros, 2);

        return [
            'filas'                    => array_values($filas),
            'mapa_codigos'             => $filas,
            'ventas_netas'             => $ventas,
            'costo_ventas'             => $costoVentas,
            'utilidad_bruta'           => $utilidadBruta,
            'gastos_operacion'         => $gastosOperacion,
            'utilidad_operativa'       => $utilidadOperativa,
            'otros_ingresos'           => $otrosIngresos,
            'gastos_otros'             => $gastosOtros,
            'utilidad_antes_impuestos' => $utilidadAntesImp,
            'reserva_legal'            => $reservaLegal,
            'tasa_isr'                 => $tasaIsr,
            'isr'                      => $isr,
            'utilidad_neta'            => $utilidadNeta,
            'ingresos_totales'         => $ingresosTotales,
            'gastos_totales'           => $gastosTotales,
            'tiene_datos'              => (abs($ingresosTotales) > 0 || abs($gastosTotales) > 0),
        ];
    }
}
