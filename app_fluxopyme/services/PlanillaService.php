<?php
declare(strict_types=1);

/**
 * Cálculo de planillas de sueldo conforme a la legislación laboral y tributaria de El Salvador:
 * - ISSS (3% laboral / 7.5% patronal, tope $1,000)
 * - AFP (7.25% laboral / 8.75% patronal, tope IBC)
 * - Retención de renta mensual (Decreto N.° 10)
 * - INSAFORP (1% patronal si >= 10 empleados)
 * - Diciembre: Aguinaldo (Código de Trabajo arts. 196-202: 15/19/21 días o proporcional; exento ISSS/AFP y exento ISR hasta $1,500)
 * - Enero: Quincena 25 (Ley Especial Quincena Veinticinco, D.L. N.° 499: 50% salario si <= $1,500 o proporcional; 100% libre de descuentos)
 */
final class PlanillaService
{
    public static function calcularParaEmpresa(int $idEmpresa, int $anio = 0, int $mes = 0): array
    {
        $anio = $anio ?: (int) date('Y');
        $mes  = $mes  ?: (int) date('n');
        $empleados = Empleado::listar($idEmpresa, null, true);
        $params = [
            'isss_laboral'            => Parametro::get('isss_laboral', 3.0),
            'isss_patronal'           => Parametro::get('isss_patronal', 7.5),
            'isss_tope'               => Parametro::get('isss_tope', 1000.0),
            'afp_laboral'             => Parametro::get('afp_laboral', 7.25),
            'afp_patronal'            => Parametro::get('afp_patronal', 8.75),
            'afp_tope'                => Parametro::get('afp_tope', 7045.06),
            'insaforp'                => Parametro::get('insaforp', 1.0),
            'insaforp_min_empleados'  => (int) Parametro::get('insaforp_min_empleados', 10),
            'aguinaldo_exento_renta'  => Parametro::get('aguinaldo_exento_renta', 1500.0),
            'quincena25_tope_salario' => Parametro::get('quincena25_tope_salario', 1500.0),
            'quincena25_porcentaje'   => Parametro::get('quincena25_porcentaje', 50.0),
        ];
        $tablaRenta = Parametro::tablaRenta();
        $aplicaInsaforp = count($empleados) >= $params['insaforp_min_empleados'];

        $lineas = [];
        foreach ($empleados as $emp) {
            $calc = self::calcularEmpleado(
                (float) $emp['salario_base'],
                $params,
                $tablaRenta,
                $aplicaInsaforp,
                $anio,
                $mes,
                (string) ($emp['fecha_ingreso'] ?? '')
            );
            $lineas[] = ['id_empleado' => (int) $emp['id_empleado']] + $calc;
        }
        return $lineas;
    }

    /** Cálculo puro por empleado (testeable sin BD). */
    public static function calcularEmpleado(
        float $salario,
        array $params,
        array $tablaRenta,
        bool $aplicaInsaforp = false,
        int $anio = 0,
        int $mes = 0,
        string $fechaIngreso = ''
    ): array {
        $params += [
            'aguinaldo_exento_renta'  => 1500.0,
            'quincena25_tope_salario' => 1500.0,
            'quincena25_porcentaje'   => 50.0,
        ];

        $salario = round($salario, 2);
        $baseIsss = min($salario, (float) $params['isss_tope']);
        $baseAfp  = min($salario, (float) $params['afp_tope']);

        $isssLab = round($baseIsss * ($params['isss_laboral'] / 100), 2);
        $afpLab  = round($baseAfp  * ($params['afp_laboral'] / 100), 2);

        // Prestaciones extraordinarias de ley en El Salvador
        $aguinaldo = ($mes === 12 && $anio > 0)
            ? self::calcularAguinaldo($salario, $fechaIngreso, $anio)
            : 0.0;
        $quincena25 = ($mes === 1 && $anio > 0)
            ? self::calcularQuincena25($salario, $fechaIngreso, $anio, (float) $params['quincena25_tope_salario'], (float) $params['quincena25_porcentaje'])
            : 0.0;

        // Solo el excedente de aguinaldo sobre el monto exento ($1,500) grava Renta; Quincena 25 es 100% exenta
        $excesoAguinaldo = max(0.0, round($aguinaldo - (float) $params['aguinaldo_exento_renta'], 2));
        $gravado = max(0.0, round($salario - $isssLab - $afpLab + $excesoAguinaldo, 2));
        $renta = self::calcularRenta($gravado, $tablaRenta);

        $liquido = round($salario + $aguinaldo + $quincena25 - $isssLab - $afpLab - $renta, 2);

        $isssPat  = round($baseIsss * ($params['isss_patronal'] / 100), 2);
        $afpPat   = round($baseAfp  * ($params['afp_patronal'] / 100), 2);
        $insaforp = $aplicaInsaforp ? round($baseIsss * ($params['insaforp'] / 100), 2) : 0.0;

        return [
            'salario'       => $salario,
            'aguinaldo'     => $aguinaldo,
            'quincena25'    => $quincena25,
            'isss_laboral'  => $isssLab,
            'afp_laboral'   => $afpLab,
            'renta'         => $renta,
            'liquido'       => $liquido,
            'isss_patronal' => $isssPat,
            'afp_patronal'  => $afpPat,
            'insaforp'      => $insaforp,
            'costo_total'   => round($salario + $aguinaldo + $quincena25 + $isssPat + $afpPat + $insaforp, 2),
        ];
    }

    /**
     * Aguinaldo de diciembre (Código de Trabajo, arts. 196–202).
     * Corte oficial: 12 de diciembre del año en curso.
     *  - < 1 año: proporcional a 15 días
     *  - 1 a < 3 años: 15 días
     *  - 3 a < 10 años: 19 días
     *  - >= 10 años: 21 días
     */
    public static function calcularAguinaldo(float $salario, string $fechaIngreso, int $anio): float
    {
        if ($salario <= 0) {
            return 0.0;
        }
        $corte = new DateTimeImmutable("$anio-12-12");
        $ingreso = $fechaIngreso ? DateTimeImmutable::createFromFormat('Y-m-d', $fechaIngreso) : false;
        if (!$ingreso) {
            return round(($salario / 30) * 15, 2);
        }
        if ($ingreso > $corte) {
            return 0.0;
        }
        $diff = $ingreso->diff($corte);
        $anios = (int) $diff->y;
        $diasTotales = (int) $diff->days;

        if ($anios < 1) {
            return round((($salario / 30) * 15) * ($diasTotales / 365), 2);
        }
        $diasAguinaldo = $anios >= 10 ? 21 : ($anios >= 3 ? 19 : 15);
        return round(($salario / 30) * $diasAguinaldo, 2);
    }

    /**
     * Quincena 25 de enero (Ley Especial Quincena Veinticinco, D.L. N.° 499).
     *  - Aplica a salarios nominales mensuales <= $1,500.00
     *  - Equivale al 50% del salario nominal (o proporcional si tiene < 1 año al 15 de enero)
     *  - Libre de ISSS, AFP y Renta
     */
    public static function calcularQuincena25(
        float $salario,
        string $fechaIngreso,
        int $anio,
        float $topeSalario = 1500.0,
        float $porcentaje = 50.0
    ): float {
        if ($salario <= 0 || $salario > $topeSalario) {
            return 0.0;
        }
        $base = $salario * ($porcentaje / 100);
        $corte = new DateTimeImmutable("$anio-01-15");
        $ingreso = $fechaIngreso ? DateTimeImmutable::createFromFormat('Y-m-d', $fechaIngreso) : false;
        if (!$ingreso) {
            return round($base, 2);
        }
        if ($ingreso > $corte) {
            return 0.0;
        }
        $diff = $ingreso->diff($corte);
        if ((int) $diff->y < 1) {
            return round($base * ((int) $diff->days / 365), 2);
        }
        return round($base, 2);
    }

    public static function calcularRenta(float $gravado, array $tablaRenta): float
    {
        if ($gravado <= 0) {
            return 0.0;
        }
        foreach ($tablaRenta as $t) {
            $desde = (float) $t['desde'];
            $hasta = $t['hasta'] !== null ? (float) $t['hasta'] : INF;
            if ($gravado >= $desde && $gravado <= $hasta) {
                $pct = (float) $t['porcentaje'];
                if ($pct <= 0) {
                    return 0.0;
                }
                $exceso = max(0.0, $gravado - (float) $t['sobre_exceso']);
                return round(($exceso * $pct / 100) + (float) $t['cuota_fija'], 2);
            }
        }
        return 0.0;
    }
}
