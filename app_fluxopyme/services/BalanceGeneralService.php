<?php
declare(strict_types=1);

/**
 * Balance General: suma jerárquica de grupos 1 (Activo), 2 (Pasivo) y 3 (Patrimonio)
 * y validación de la ecuación patrimonial (Activo = Pasivo + Patrimonio).
 */
final class BalanceGeneralService
{
    public static function calcular(int $idEmpresa, int $idPeriodo): array
    {
        $cuentas = Cuenta::listar($idEmpresa);
        $saldos = Saldo::mapaPorPeriodo($idPeriodo);
        return self::calcularDesdeDatos($cuentas, $saldos);
    }

    /** Cálculo puro sobre arreglos (testeable sin BD). */
    public static function calcularDesdeDatos(array $cuentas, array $saldos): array
    {
        $porId = [];
        $hijos = [];
        foreach ($cuentas as $c) {
            $grupo = (int) $c['grupo'];
            if ($grupo < 1 || $grupo > 3) {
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
                $valor = round($bruto * Cuenta::signoEnGrupo($c), 2);
                return $totales[$id] = $valor;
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

        // Construir filas ordenadas por grupo (1, 2, 3) y rubros clave
        $grupos = [1 => [], 2 => [], 3 => []];
        $rubros = [
            'ACTIVO_CORRIENTE'   => 0.0,
            'CXC'                => 0.0,
            'INVENTARIO'         => 0.0,
            'PASIVO_CORRIENTE'   => 0.0,
            'RESERVA_LEGAL'      => 0.0,
            'UTILIDAD_EJERCICIO' => 0.0,
        ];
        $totalesGrupo = [1 => 0.0, 2 => 0.0, 3 => 0.0];

        foreach ($cuentas as $c) {
            $g = (int) $c['grupo'];
            if ($g < 1 || $g > 3) {
                continue;
            }
            $id = (int) $c['id_cuenta'];
            $monto = $totales[$id] ?? 0.0;
            $grupos[$g][] = [
                'id_cuenta'         => $id,
                'codigo'            => $c['codigo'],
                'nombre'            => $c['nombre'],
                'nivel'             => (int) $c['nivel'],
                'grupo'             => $g,
                'naturaleza'        => $c['naturaleza'],
                'rubro'             => $c['rubro'],
                'acepta_movimiento' => (int) $c['acepta_movimiento'],
                'contra'            => Cuenta::signoEnGrupo($c) === -1,
                'saldo_bruto'       => (float) ($saldos[$id] ?? 0.0),
                'monto'             => $monto,
            ];
            if ((int) $c['nivel'] === 1) {
                $totalesGrupo[$g] = round($totalesGrupo[$g] + $monto, 2);
            }
            if (!empty($c['rubro']) && array_key_exists($c['rubro'], $rubros)) {
                $rubros[$c['rubro']] = round($rubros[$c['rubro']] + $monto, 2);
            }
        }

        $totalActivo = $totalesGrupo[1];
        $totalPasivo = $totalesGrupo[2];
        $totalPatrimonio = $totalesGrupo[3];
        $pasivoMasPatrimonio = round($totalPasivo + $totalPatrimonio, 2);
        $diferencia = round($totalActivo - $pasivoMasPatrimonio, 2);
        $tieneDatos = (abs($totalActivo) > 0 || abs($totalPasivo) > 0 || abs($totalPatrimonio) > 0);

        return [
            'grupos'                => $grupos,
            'total_activo'          => $totalActivo,
            'total_pasivo'          => $totalPasivo,
            'total_patrimonio'      => $totalPatrimonio,
            'pasivo_mas_patrimonio' => $pasivoMasPatrimonio,
            'diferencia'            => $diferencia,
            'cuadra'                => abs($diferencia) < 0.01,
            'tiene_datos'           => $tieneDatos,
            'rubros'                => $rubros,
            'mapa_codigos'          => self::mapaPorCodigo($grupos),
        ];
    }

    private static function mapaPorCodigo(array $grupos): array
    {
        $m = [];
        foreach ($grupos as $filas) {
            foreach ($filas as $f) {
                $m[$f['codigo']] = $f;
            }
        }
        return $m;
    }
}
