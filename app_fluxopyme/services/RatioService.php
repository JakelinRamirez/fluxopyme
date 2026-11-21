<?php
declare(strict_types=1);

/**
 * 9 indicadores financieros (Liquidez, Endeudamiento, Eficiencia, Rentabilidad)
 * y comparador sectorial comparacion() que excluye a la empresa evaluada.
 */
final class RatioService
{
    public static function calcular(int $idEmpresa, int $idPeriodo): array
    {
        $periodo = Periodo::find($idPeriodo, $idEmpresa);
        $bg = BalanceGeneralService::calcular($idEmpresa, $idPeriodo);
        $er = EstadoResultadosService::calcular($idEmpresa, $idPeriodo);

        $bgPrev = null;
        if ($periodo) {
            $prev = Periodo::anterior($periodo);
            if ($prev) {
                $tmp = BalanceGeneralService::calcular($idEmpresa, (int) $prev['id_periodo']);
                if ($tmp['tiene_datos']) {
                    $bgPrev = $tmp;
                }
            }
        }
        return self::calcularDesdeEstados($bg, $er, $bgPrev);
    }

    /** Cálculo puro de los 9 indicadores (testeable sin BD). */
    public static function calcularDesdeEstados(array $bg, array $er, ?array $bgPrev = null): array
    {
        $ac   = (float) $bg['rubros']['ACTIVO_CORRIENTE'];
        $inv  = (float) $bg['rubros']['INVENTARIO'];
        $cxc  = (float) $bg['rubros']['CXC'];
        $pc   = (float) $bg['rubros']['PASIVO_CORRIENTE'];
        $at   = (float) $bg['total_activo'];
        $pt   = (float) $bg['total_pasivo'];
        $pat  = (float) $bg['total_patrimonio'];

        $ventas = (float) $er['ventas_netas'];
        $costo  = (float) $er['costo_ventas'];
        $uneta  = (float) $er['utilidad_neta'];

        // Promedio con el período anterior cuando existe
        $invProm = ($bgPrev !== null && $bgPrev['rubros']['INVENTARIO'] > 0)
            ? ($inv + (float) $bgPrev['rubros']['INVENTARIO']) / 2
            : $inv;
        $cxcProm = ($bgPrev !== null && $bgPrev['rubros']['CXC'] > 0)
            ? ($cxc + (float) $bgPrev['rubros']['CXC']) / 2
            : $cxc;

        $rc   = div($ac, $pc);
        $pa   = div($ac - $inv, $pc);
        $ge   = ($r = div($pt, $at)) !== null ? $r * 100 : null;
        $ep   = ($r = div($pt, $pat)) !== null ? $r * 100 : null;
        $rinv = div($costo, $invProm);
        $rcxc = div($ventas, $cxcProm);
        $roe  = ($r = div($uneta, $pat)) !== null ? $r * 100 : null;
        $roa  = ($r = div($uneta, $at)) !== null ? $r * 100 : null;
        $mv   = ($r = div($uneta, $ventas)) !== null ? $r * 100 : null;

        $diasInv = ($rinv !== null && $rinv > 0) ? round(360 / $rinv, 1) : null;
        $diasCxc = ($rcxc !== null && $rcxc > 0) ? round(360 / $rcxc, 1) : null;

        $ratios = [
            'razon_circulante' => self::meta(
                'Liquidez', 'Razón circulante', 'Activo corriente / Pasivo corriente',
                $rc !== null ? round($rc, 2) : null, 'veces', true,
                self::semaforoMayor($rc, 1.5, 1.0),
                $rc === null ? 'Sin pasivo corriente registrado.' : sprintf('Por cada $1.00 de deuda a corto plazo, la empresa cuenta con $%.2f en activos corrientes.', $rc)
            ),
            'prueba_acida' => self::meta(
                'Liquidez', 'Prueba ácida', '(Activo corriente − Inventarios) / Pasivo corriente',
                $pa !== null ? round($pa, 2) : null, 'veces', true,
                self::semaforoMayor($pa, 1.0, 0.7),
                $pa === null ? 'Sin pasivo corriente registrado.' : sprintf('Sin vender inventario, la empresa cubre $%.2f por cada $1.00 exigible a corto plazo.', $pa)
            ),
            'grado_endeudamiento' => self::meta(
                'Endeudamiento', 'Grado de endeudamiento', '(Pasivo total / Activo total) × 100',
                $ge !== null ? round($ge, 2) : null, '%', false,
                self::semaforoMenor($ge, 50.0, 70.0),
                $ge === null ? 'Sin activos registrados.' : sprintf('El %.2f%% de los activos totales está financiado por terceros.', $ge)
            ),
            'endeudamiento_patrimonial' => self::meta(
                'Endeudamiento', 'Endeudamiento patrimonial', '(Pasivo total / Patrimonio) × 100',
                $ep !== null ? round($ep, 2) : null, '%', false,
                self::semaforoMenor($ep, 100.0, 150.0),
                $ep === null ? 'Sin patrimonio registrado.' : sprintf('Los pasivos representan el %.2f%% del capital propio de los socios.', $ep)
            ),
            'rotacion_inventarios' => self::meta(
                'Eficiencia', 'Rotación de inventarios', 'Costo de ventas / Inventario promedio',
                $rinv !== null ? round($rinv, 2) : null, 'veces', true,
                self::semaforoMayor($rinv, 6.0, 3.0),
                $rinv === null ? 'No aplica o sin inventarios registrados.' : sprintf('El inventario rota %.2f veces al año (cada %s días).', $rinv, $diasInv ?? '—'),
                $diasInv !== null ? "$diasInv días" : null
            ),
            'rotacion_cxc' => self::meta(
                'Eficiencia', 'Rotación de cuentas por cobrar', 'Ventas netas / Cuentas por cobrar promedio',
                $rcxc !== null ? round($rcxc, 2) : null, 'veces', true,
                self::semaforoMayor($rcxc, 8.0, 4.0),
                $rcxc === null ? 'Sin cuentas por cobrar registradas.' : sprintf('Las cuentas por cobrar se recuperan %.2f veces al año (cada %s días).', $rcxc, $diasCxc ?? '—'),
                $diasCxc !== null ? "$diasCxc días" : null
            ),
            'roe' => self::meta(
                'Rentabilidad', 'ROE (Rentabilidad sobre patrimonio)', '(Utilidad neta / Patrimonio) × 100',
                $roe !== null ? round($roe, 2) : null, '%', true,
                self::semaforoMayor($roe, 15.0, 8.0),
                $roe === null ? 'Sin patrimonio registrado.' : sprintf('Cada $100 invertidos por los accionistas generaron $%.2f de utilidad neta.', $roe)
            ),
            'roa' => self::meta(
                'Rentabilidad', 'ROA (Rentabilidad sobre activos)', '(Utilidad neta / Activo total) × 100',
                $roa !== null ? round($roa, 2) : null, '%', true,
                self::semaforoMayor($roa, 8.0, 4.0),
                $roa === null ? 'Sin activos registrados.' : sprintf('Los activos totales generaron un rendimiento neto de %.2f%%.', $roa)
            ),
            'margen_ventas' => self::meta(
                'Rentabilidad', 'Margen sobre ventas', '(Utilidad neta / Ventas netas) × 100',
                $mv !== null ? round($mv, 2) : null, '%', true,
                self::semaforoMayor($mv, 10.0, 4.0),
                $mv === null ? 'Sin ventas registradas.' : sprintf('De cada $100 vendidos quedan $%.2f de utilidad neta.', $mv)
            ),
        ];

        return [
            'ratios'            => $ratios,
            'uso_promedio_prev' => $bgPrev !== null,
            'base'              => compact('ac', 'inv', 'cxc', 'pc', 'at', 'pt', 'pat', 'ventas', 'costo', 'uneta'),
        ];
    }

    /**
     * Comparador sectorial: promedia los 9 ratios de las demás empresas activas
     * del mismo sector en el año indicado, EXCLUYENDO a la empresa evaluada.
     */
    public static function comparacion(int $idEmpresa, int $anio): array
    {
        $empresa = Empresa::find($idEmpresa);
        $periodo = Periodo::porAnio($idEmpresa, $anio);
        if (!$empresa || !$periodo) {
            return [
                'empresa'          => $empresa,
                'anio'             => $anio,
                'competidoras'     => [],
                'filas'            => [],
                'muestra_pequena'  => true,
                'sin_competidoras' => true,
            ];
        }

        $propios = self::calcular($idEmpresa, (int) $periodo['id_periodo'])['ratios'];

        // Buscar empresas activas del mismo sector, EXCLUYENDO la evaluada, que tengan saldos en ese año
        $competidoras = DB::all(
            'SELECT e.id_empresa, e.nombre_comercial, p.id_periodo
             FROM empresas e
             JOIN periodos_fiscales p ON p.id_empresa = e.id_empresa AND p.anio = ?
             WHERE e.id_sector = ? AND e.id_empresa <> ? AND e.estado = 1
               AND EXISTS (SELECT 1 FROM saldos_cuenta s WHERE s.id_periodo = p.id_periodo)
             ORDER BY e.nombre_comercial',
            [$anio, (int) $empresa['id_sector'], $idEmpresa]
        );

        $acumulados = [];
        $detalleCompetidoras = [];
        foreach ($competidoras as $comp) {
            $rComp = self::calcular((int) $comp['id_empresa'], (int) $comp['id_periodo'])['ratios'];
            $detalleCompetidoras[] = [
                'id_empresa' => (int) $comp['id_empresa'],
                'nombre'     => $comp['nombre_comercial'],
                'ratios'     => $rComp,
            ];
            foreach ($rComp as $clave => $info) {
                if ($info['valor'] !== null) {
                    $acumulados[$clave][] = (float) $info['valor'];
                }
            }
        }

        $filas = [];
        foreach ($propios as $clave => $info) {
            $vals = $acumulados[$clave] ?? [];
            $promedio = $vals ? round(array_sum($vals) / count($vals), 2) : null;
            $valEmp = $info['valor'];
            $dif = ($valEmp !== null && $promedio !== null) ? round($valEmp - $promedio, 2) : null;

            $evaluacion = 'Sin datos sectoriales';
            $clase = 'secondary';
            if ($valEmp !== null && $promedio !== null) {
                $umbral = max(0.05, abs($promedio) * 0.05);
                if (abs($dif) <= $umbral) {
                    $evaluacion = 'En línea con el sector';
                    $clase = 'info';
                } elseif (($info['mayor_mejor'] && $dif > 0) || (!$info['mayor_mejor'] && $dif < 0)) {
                    $evaluacion = 'Mejor que el sector';
                    $clase = 'success';
                } else {
                    $evaluacion = 'Por debajo del sector';
                    $clase = 'warning';
                }
            }

            $filas[$clave] = [
                'clave'       => $clave,
                'grupo'       => $info['grupo'],
                'nombre'      => $info['nombre'],
                'unidad'      => $info['unidad'],
                'mayor_mejor' => $info['mayor_mejor'],
                'empresa'     => $valEmp,
                'sector'      => $promedio,
                'diferencia'  => $dif,
                'n_muestra'   => count($vals),
                'evaluacion'  => $evaluacion,
                'clase'       => $clase,
            ];
        }

        return [
            'empresa'          => $empresa,
            'anio'             => $anio,
            'competidoras'     => $detalleCompetidoras,
            'filas'            => $filas,
            'muestra_pequena'  => count($detalleCompetidoras) < 2,
            'sin_competidoras' => count($detalleCompetidoras) === 0,
        ];
    }

    private static function meta(
        string $grupo, string $nombre, string $formula, ?float $valor, string $unidad,
        bool $mayorMejor, string $semaforo, string $interpretacion, ?string $extra = null
    ): array {
        return [
            'grupo'          => $grupo,
            'nombre'         => $nombre,
            'formula'        => $formula,
            'valor'          => $valor,
            'unidad'         => $unidad,
            'mayor_mejor'    => $mayorMejor,
            'semaforo'       => $semaforo,
            'interpretacion' => $interpretacion,
            'extra'          => $extra,
        ];
    }

    private static function semaforoMayor(?float $v, float $bueno, float $aceptable): string
    {
        if ($v === null) return 'gris';
        return $v >= $bueno ? 'verde' : ($v >= $aceptable ? 'amarillo' : 'rojo');
    }

    private static function semaforoMenor(?float $v, float $bueno, float $aceptable): string
    {
        if ($v === null) return 'gris';
        return $v <= $bueno ? 'verde' : ($v <= $aceptable ? 'amarillo' : 'rojo');
    }
}
