<?php
declare(strict_types=1);

/**
 * Saldos contables por cuenta y período fiscal.
 */
final class Saldo
{
    /** Retorna [id_cuenta => float saldo] para un período. */
    public static function mapaPorPeriodo(int $idPeriodo): array
    {
        $pairs = DB::pairs('SELECT id_cuenta, saldo FROM saldos_cuenta WHERE id_periodo = ?', [$idPeriodo]);
        return array_map('floatval', $pairs);
    }

    /** Guarda en lote los saldos de cuentas de movimiento de un período abierto. */
    public static function guardarLote(int $idEmpresa, int $idPeriodo, array $saldos): int
    {
        $validas = array_flip(array_map('intval', DB::column(
            'SELECT id_cuenta FROM cuentas_contables WHERE id_empresa = ? AND acepta_movimiento = 1',
            [$idEmpresa]
        )));

        return DB::transaction(function () use ($idPeriodo, $saldos, $validas): int {
            $guardados = 0;
            $stmt = DB::pdo()->prepare(
                'INSERT INTO saldos_cuenta (id_periodo, id_cuenta, saldo) VALUES (:p, :c, :s)
                 ON DUPLICATE KEY UPDATE saldo = VALUES(saldo)'
            );
            foreach ($saldos as $idCuenta => $valor) {
                $idC = (int) $idCuenta;
                if (!isset($validas[$idC])) {
                    continue;
                }
                $num = is_numeric($valor) ? round((float) $valor, 2) : 0.0;
                $stmt->execute(['p' => $idPeriodo, 'c' => $idC, 's' => $num]);
                $guardados++;
            }
            return $guardados;
        });
    }

    /**
     * Consolida las transacciones activas del período en saldos_cuenta para las cuentas 4.* y 5.*
     * mapeadas desde las categorías de ingresos y gastos.
     */
    public static function consolidarDesdeTransacciones(int $idEmpresa, int $idPeriodo): int
    {
        $totales = DB::all(
            'SELECT c.id_cuenta, SUM(t.monto) AS total
             FROM transacciones t
             JOIN categorias c ON c.id_categoria = t.id_categoria
             JOIN cuentas_contables cc ON cc.id_cuenta = c.id_cuenta AND cc.acepta_movimiento = 1 AND cc.grupo IN (4, 5)
             WHERE t.id_empresa = ? AND t.id_periodo = ? AND t.estado = 1
             GROUP BY c.id_cuenta',
            [$idEmpresa, $idPeriodo]
        );

        return DB::transaction(function () use ($idEmpresa, $idPeriodo, $totales): int {
            // Reiniciar a 0 las cuentas de resultados (4.* y 5.*) vinculadas a categorías antes de consolidar
            DB::exec(
                'DELETE s FROM saldos_cuenta s
                 JOIN cuentas_contables cc ON cc.id_cuenta = s.id_cuenta
                 WHERE s.id_periodo = ? AND cc.id_empresa = ? AND cc.grupo IN (4, 5)',
                [$idPeriodo, $idEmpresa]
            );
            $stmt = DB::pdo()->prepare(
                'INSERT INTO saldos_cuenta (id_periodo, id_cuenta, saldo) VALUES (:p, :c, :s)
                 ON DUPLICATE KEY UPDATE saldo = VALUES(saldo)'
            );
            foreach ($totales as $r) {
                $stmt->execute([
                    'p' => $idPeriodo,
                    'c' => (int) $r['id_cuenta'],
                    's' => round((float) $r['total'], 2),
                ]);
            }
            return count($totales);
        });
    }
}
