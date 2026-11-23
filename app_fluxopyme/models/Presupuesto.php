<?php
declare(strict_types=1);

/**
 * Presupuestos anuales por período fiscal (desglosados por cuenta 4.* / 5.* y mes).
 */
final class Presupuesto
{
    public static function listar(int $idEmpresa): array
    {
        return DB::all(
            'SELECT pr.id_presupuesto, pr.id_empresa, pr.id_periodo, pr.nombre, pr.estado, pr.created_at,
                    pf.anio,
                    COALESCE(SUM(CASE WHEN cc.grupo = 4 THEN d.monto ELSE 0 END), 0) AS total_ingresos,
                    COALESCE(SUM(CASE WHEN cc.grupo = 5 THEN d.monto ELSE 0 END), 0) AS total_gastos
             FROM presupuestos pr
             JOIN periodos_fiscales pf ON pf.id_periodo = pr.id_periodo
             LEFT JOIN presupuesto_detalle d ON d.id_presupuesto = pr.id_presupuesto
             LEFT JOIN cuentas_contables cc ON cc.id_cuenta = d.id_cuenta
             WHERE pr.id_empresa = ?
             GROUP BY pr.id_presupuesto, pr.id_empresa, pr.id_periodo, pr.nombre, pr.estado, pr.created_at, pf.anio
             ORDER BY pf.anio DESC',
            [$idEmpresa]
        );
    }

    public static function find(int $id, int $idEmpresa): ?array
    {
        return DB::one(
            'SELECT pr.*, pf.anio, pf.fecha_inicio, pf.fecha_fin
             FROM presupuestos pr
             JOIN periodos_fiscales pf ON pf.id_periodo = pr.id_periodo
             WHERE pr.id_presupuesto = ? AND pr.id_empresa = ?',
            [$id, $idEmpresa]
        );
    }

    public static function porPeriodo(int $idPeriodo): ?array
    {
        return DB::one('SELECT * FROM presupuestos WHERE id_periodo = ?', [$idPeriodo]);
    }

    public static function crear(int $idEmpresa, int $idPeriodo, string $nombre): int
    {
        return DB::insert('presupuestos', [
            'id_empresa' => $idEmpresa,
            'id_periodo' => $idPeriodo,
            'nombre'     => $nombre,
            'estado'     => 'BORRADOR',
        ]);
    }

    /** Retorna [id_cuenta => [1..12 => monto]]. */
    public static function matriz(int $idPresupuesto): array
    {
        $rows = DB::all('SELECT id_cuenta, mes, monto FROM presupuesto_detalle WHERE id_presupuesto = ?', [$idPresupuesto]);
        $m = [];
        foreach ($rows as $r) {
            $m[(int) $r['id_cuenta']][(int) $r['mes']] = (float) $r['monto'];
        }
        return $m;
    }

    /** Guarda montos mensuales (matriz[id_cuenta][mes] = monto). */
    public static function guardarMatriz(int $idEmpresa, int $idPresupuesto, array $matriz): void
    {
        $validas = array_flip(array_map('intval', DB::column(
            'SELECT id_cuenta FROM cuentas_contables WHERE id_empresa = ? AND acepta_movimiento = 1 AND grupo IN (4, 5)',
            [$idEmpresa]
        )));

        DB::transaction(function () use ($idPresupuesto, $matriz, $validas): void {
            $stmt = DB::pdo()->prepare(
                'INSERT INTO presupuesto_detalle (id_presupuesto, id_cuenta, mes, monto) VALUES (:p, :c, :m, :v)
                 ON DUPLICATE KEY UPDATE monto = VALUES(monto)'
            );
            foreach ($matriz as $idCuenta => $meses) {
                $idC = (int) $idCuenta;
                if (!isset($validas[$idC]) || !is_array($meses)) {
                    continue;
                }
                for ($mes = 1; $mes <= 12; $mes++) {
                    $val = isset($meses[$mes]) && is_numeric($meses[$mes]) ? max(0.0, round((float) $meses[$mes], 2)) : 0.0;
                    $stmt->execute(['p' => $idPresupuesto, 'c' => $idC, 'm' => $mes, 'v' => $val]);
                }
            }
        });
    }

    public static function aprobar(int $id, int $idEmpresa): void
    {
        DB::exec("UPDATE presupuestos SET estado = 'APROBADO' WHERE id_presupuesto = ? AND id_empresa = ?", [$id, $idEmpresa]);
    }
}
