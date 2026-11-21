<?php
declare(strict_types=1);

/**
 * Períodos fiscales (1 de enero al 31 de diciembre, Ley de ISR).
 */
final class Periodo
{
    public static function crear(int $idEmpresa, int $anio): int
    {
        return DB::insert('periodos_fiscales', [
            'id_empresa'   => $idEmpresa,
            'anio'         => $anio,
            'fecha_inicio' => "$anio-01-01",
            'fecha_fin'    => "$anio-12-31",
            'estado'       => 'ABIERTO',
        ]);
    }

    public static function find(int $idPeriodo, int $idEmpresa): ?array
    {
        return DB::one('SELECT * FROM periodos_fiscales WHERE id_periodo = ? AND id_empresa = ?', [$idPeriodo, $idEmpresa]);
    }

    public static function porAnio(int $idEmpresa, int $anio): ?array
    {
        return DB::one('SELECT * FROM periodos_fiscales WHERE id_empresa = ? AND anio = ?', [$idEmpresa, $anio]);
    }

    /** Lista de períodos de la empresa (más reciente primero). */
    public static function listar(int $idEmpresa): array
    {
        return DB::all(
            'SELECT p.*,
                    (SELECT COUNT(*) FROM transacciones t WHERE t.id_periodo = p.id_periodo AND t.estado = 1) AS transacciones,
                    (SELECT COUNT(*) FROM saldos_cuenta s WHERE s.id_periodo = p.id_periodo) AS saldos
             FROM periodos_fiscales p WHERE p.id_empresa = ? ORDER BY p.anio DESC',
            [$idEmpresa]
        );
    }

    /** Período anterior (año - 1) si existe. */
    public static function anterior(array $periodo): ?array
    {
        return self::porAnio((int) $periodo['id_empresa'], (int) $periodo['anio'] - 1);
    }

    /** Período abierto que contiene la fecha indicada. */
    public static function abiertoParaFecha(int $idEmpresa, string $fecha): ?array
    {
        return DB::one(
            "SELECT * FROM periodos_fiscales WHERE id_empresa = ? AND ? BETWEEN fecha_inicio AND fecha_fin AND estado = 'ABIERTO'",
            [$idEmpresa, $fecha]
        );
    }

    /** Período seleccionado por ?periodo=ID o, por defecto, el más reciente con saldos. */
    public static function seleccionado(int $idEmpresa, ?int $idPeriodo = null, bool $preferirConSaldos = true): ?array
    {
        if ($idPeriodo) {
            $p = self::find($idPeriodo, $idEmpresa);
            if ($p) {
                return $p;
            }
        }
        if ($preferirConSaldos) {
            $p = DB::one(
                'SELECT p.* FROM periodos_fiscales p WHERE p.id_empresa = ?
                 AND EXISTS (SELECT 1 FROM saldos_cuenta s WHERE s.id_periodo = p.id_periodo)
                 ORDER BY p.anio DESC LIMIT 1',
                [$idEmpresa]
            );
            if ($p) {
                return $p;
            }
        }
        return DB::one('SELECT * FROM periodos_fiscales WHERE id_empresa = ? ORDER BY anio DESC LIMIT 1', [$idEmpresa]);
    }

    public static function estaAbierto(array $periodo): bool
    {
        return $periodo['estado'] === 'ABIERTO';
    }
}
