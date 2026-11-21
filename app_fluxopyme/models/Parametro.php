<?php
declare(strict_types=1);

/**
 * Parámetros legales de El Salvador (tasas, topes) y tabla de renta.
 */
final class Parametro
{
    private static ?array $cache = null;

    public static function get(string $clave, float $default = 0.0): float
    {
        self::$cache ??= array_map('floatval', DB::pairs('SELECT clave, valor FROM parametros_legales'));
        return self::$cache[$clave] ?? $default;
    }

    public static function todos(): array
    {
        return DB::all('SELECT * FROM parametros_legales ORDER BY clave');
    }

    public static function actualizar(string $clave, float $valor): void
    {
        DB::exec('UPDATE parametros_legales SET valor = ? WHERE clave = ?', [$valor, $clave]);
        self::$cache = null;
    }

    public static function tablaRenta(): array
    {
        return DB::all('SELECT * FROM tabla_renta ORDER BY tramo');
    }

    public static function limpiarCache(): void
    {
        self::$cache = null;
    }
}
