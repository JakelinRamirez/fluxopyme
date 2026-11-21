<?php
declare(strict_types=1);

/**
 * Generación de respaldo SQL en PHP puro (sin exec() ni mysqldump),
 * compatible con hosting gratuito (InfinityFree).
 */
final class BackupService
{
    public static function generarSql(): string
    {
        $pdo = DB::pdo();
        $tablas = DB::column('SHOW TABLES');

        $out = [];
        $out[] = '-- =====================================================================';
        $out[] = '-- Respaldo de base de datos: ' . APP_NAME . ' v' . APP_VERSION;
        $out[] = '-- Fecha de generación: ' . date('Y-m-d H:i:s') . ' (America/El_Salvador)';
        $out[] = '-- Base de datos: ' . DB_NAME;
        $out[] = '-- =====================================================================';
        $out[] = 'SET NAMES utf8mb4;';
        $out[] = 'SET FOREIGN_KEY_CHECKS = 0;';
        $out[] = '';

        foreach ($tablas as $tabla) {
            $t = '`' . str_replace('`', '``', $tabla) . '`';
            $create = DB::one("SHOW CREATE TABLE $t");
            $ddl = $create['Create Table'] ?? '';
            $out[] = "-- Estructura de $t";
            $out[] = "DROP TABLE IF EXISTS $t;";
            $out[] = $ddl . ';';
            $out[] = '';

            $rows = DB::all("SELECT * FROM $t");
            if ($rows) {
                $cols = array_map(fn($c) => '`' . str_replace('`', '``', $c) . '`', array_keys($rows[0]));
                $colList = implode(', ', $cols);
                foreach (array_chunk($rows, 100) as $lote) {
                    $vals = [];
                    foreach ($lote as $row) {
                        $items = [];
                        foreach ($row as $v) {
                            $items[] = $v === null ? 'NULL' : $pdo->quote((string) $v);
                        }
                        $vals[] = '(' . implode(', ', $items) . ')';
                    }
                    $out[] = "INSERT INTO $t ($colList) VALUES\n" . implode(",\n", $vals) . ';';
                }
                $out[] = '';
            }
        }

        $out[] = 'SET FOREIGN_KEY_CHECKS = 1;';
        return implode("\n", $out) . "\n";
    }

    public static function estadisticas(): array
    {
        $tablas = DB::column('SHOW TABLES');
        $stats = [];
        foreach ($tablas as $t) {
            $safe = '`' . str_replace('`', '``', $t) . '`';
            $stats[] = [
                'tabla'     => $t,
                'registros' => (int) DB::value("SELECT COUNT(*) FROM $safe"),
            ];
        }
        return $stats;
    }
}
