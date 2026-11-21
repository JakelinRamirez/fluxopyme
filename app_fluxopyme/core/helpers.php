<?php
declare(strict_types=1);

/**
 * Funciones auxiliares disponibles en controladores y vistas.
 */

/** Escapa texto para HTML (prevención de XSS). */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** URL interna: url('transaccion/editar', ['id' => 5]) */
function url(string $route = '', array $params = []): string
{
    $q = $route !== '' ? ['r' => $route] + $params : $params;
    return BASE_URL . '/index.php' . ($q ? '?' . http_build_query($q) : '');
}

function asset(string $path): string
{
    return BASE_URL . '/public/' . ltrim($path, '/') . '?v=' . APP_VERSION;
}

/** Formato monetario US$: 1234.5 → $1,234.50 ; -10 → -$10.00 */
function money(mixed $n, int $dec = 2): string
{
    if ($n === null || $n === '') {
        return '—';
    }
    $n = (float) $n;
    $s = '$' . number_format(abs($n), $dec, '.', ',');
    return $n < 0 && round($n, $dec) != 0 ? '-' . $s : $s;
}

function num(mixed $n, int $dec = 2): string
{
    if ($n === null || $n === '') {
        return 'N/D';
    }
    return number_format((float) $n, $dec, '.', ',');
}

/** Porcentaje: 12.345 → 12.35 % ; null → N/D */
function pct(mixed $n, int $dec = 2): string
{
    if ($n === null || $n === '') {
        return 'N/D';
    }
    return number_format((float) $n, $dec, '.', ',') . ' %';
}

/** Fecha Y-m-d → dd/mm/aaaa */
function fecha(?string $ymd, bool $conHora = false): string
{
    if (!$ymd) {
        return '—';
    }
    $t = strtotime($ymd);
    return $t ? date($conHora ? 'd/m/Y H:i' : 'd/m/Y', $t) : '—';
}

function mes_nombre(int $m): string
{
    return ['', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto',
        'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'][$m] ?? '';
}

function mes_corto(int $m): string
{
    return ['', 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'][$m] ?? '';
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
}

function can(string|array $permiso): bool
{
    return is_array($permiso) ? Auth::canAny($permiso) : Auth::can($permiso);
}

/** Valor anterior de un campo de formulario (tras error de validación). */
function old(string $key, mixed $default = ''): mixed
{
    return $_SESSION['_old'][$key] ?? $default;
}

function err(string $key): string
{
    $m = $_SESSION['_errors'][$key] ?? null;
    return $m ? '<div class="invalid-feedback d-block">' . e($m) . '</div>' : '';
}

function err_class(string $key): string
{
    return isset($_SESSION['_errors'][$key]) ? ' is-invalid' : '';
}

function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function flashes(): array
{
    $f = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $f;
}

function selected(mixed $a, mixed $b): string
{
    return (string) $a === (string) $b ? ' selected' : '';
}

function checked(bool $cond): string
{
    return $cond ? ' checked' : '';
}

/** Clase "active" si la ruta actual comienza con el prefijo indicado. */
function active(string $prefix): string
{
    $current = Router::current();
    return ($current === $prefix || str_starts_with($current, rtrim($prefix, '/') . '/')) ? ' active' : '';
}

/** Clase CSS según signo de un valor. */
function signo_class(?float $n): string
{
    if ($n === null) {
        return 'text-muted';
    }
    return $n > 0 ? 'text-success' : ($n < 0 ? 'text-danger' : 'text-muted');
}

/** División segura: retorna null si el denominador es 0. */
function div(float $a, float $b): ?float
{
    return abs($b) < 0.000001 ? null : $a / $b;
}

/** Codifica datos para JavaScript dentro de HTML de forma segura. */
function js(mixed $data): string
{
    return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
}

function ip_cliente(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'cli'), 0, 45);
}
