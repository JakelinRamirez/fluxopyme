<?php
/**
 * FluxoPyme - Configuración general
 * Universidad de El Salvador - ANF115 - Grupo 2
 *
 * Detecta automáticamente si corre en XAMPP (local) o en el hosting.
 * Las credenciales locales pueden sobreescribirse en config/config.local.php
 * (archivo opcional que retorna un arreglo con las claves de $db).
 */
declare(strict_types=1);

define('APP_NAME', 'FluxoPyme');
define('APP_VERSION', '1.1.0');
define('APP_ROOT', dirname(__DIR__));

$serverName = strtolower($_SERVER['SERVER_NAME'] ?? '');
$esLocal = PHP_SAPI === 'cli' || in_array($serverName, ['localhost', '127.0.0.1', '::1'], true);
define('APP_ENV', $esLocal ? 'local' : 'produccion');
define('APP_DEBUG', $esLocal);

if (getenv('DB_HOST') !== false && getenv('DB_HOST') !== '') {
    // Entorno Cloud (Render + TiDB Cloud u otro proveedor por variables de entorno)
    $db = [
        'host' => (string) getenv('DB_HOST'),
        'port' => (int) (getenv('DB_PORT') ?: 4000),
        'name' => (string) (getenv('DB_NAME') ?: 'fluxopyme'),
        'user' => (string) getenv('DB_USER'),
        'pass' => (string) getenv('DB_PASS'),
        'ssl'  => filter_var(getenv('DB_SSL') ?: '1', FILTER_VALIDATE_BOOLEAN),
    ];
} elseif ($esLocal) {
    $db = [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'fluxopyme',
        'user' => 'root',
        'pass' => '',
        'ssl'  => false,
    ];
    if (is_file(__DIR__ . '/config.local.php')) {
        $local = require __DIR__ . '/config.local.php';
        if (is_array($local)) {
            $db = array_merge($db, $local);
        }
    }
} else {
    // En producción (Render) configurar las variables de entorno DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS, DB_SSL
    $db = [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'fluxopyme',
        'user' => 'root',
        'pass' => '',
        'ssl'  => false,
    ];
}

define('DB_HOST', $db['host']);
define('DB_PORT', (int) $db['port']);
define('DB_NAME', $db['name']);
define('DB_USER', $db['user']);
define('DB_PASS', $db['pass']);
define('DB_SSL',  !empty($db['ssl']));
unset($db, $local);

// URL base detectada automáticamente (funciona en subcarpeta o en raíz)
if (PHP_SAPI !== 'cli') {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || str_contains((string) ($_SERVER['HTTP_CF_VISITOR'] ?? ''), '"https"');
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $dir = rtrim($dir, '/');
    define('BASE_URL', ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $dir);
    define('IS_HTTPS', $https);
} else {
    define('BASE_URL', 'http://localhost/fluxopyme');
    define('IS_HTTPS', false);
}

define('SESSION_TIMEOUT', 30 * 60);   // 30 minutos de inactividad
define('LOGIN_MAX_INTENTOS', 5);
define('LOGIN_BLOQUEO_MIN', 15);
define('POR_PAGINA', 15);

// Datos institucionales del proyecto
define('INSTITUCION', 'Universidad de El Salvador');
define('MATERIA', 'Análisis Financiero (ANF115)');
define('DOCENTE', 'Ing. Claudia Jacqueline Meléndez García');
define('GRUPO', 'Grupo 2');
const INTEGRANTES = [
    ['nombre' => 'Jakelin Johana Ramírez Hernández',  'carnet' => 'RH21014', 'rol_equipo' => 'Arquitectura & UI'],
    ['nombre' => 'Santiago Tadeo Del Pinal Chávez',   'carnet' => 'DP19004', 'rol_equipo' => 'Base de Datos & Seguridad'],
    ['nombre' => 'David Josué Vásquez Pérez',         'carnet' => 'VP20002', 'rol_equipo' => 'Estados & Ratios'],
    ['nombre' => 'Stefany Lisseth Hernández Nunfio',  'carnet' => 'HN21006', 'rol_equipo' => 'Contabilidad & Reportes'],
    ['nombre' => 'Jaime Eduardo Vigil Cardona',       'carnet' => 'VC18049', 'rol_equipo' => 'Análisis & Pruebas QA'],
];

date_default_timezone_set('America/El_Salvador');
mb_internal_encoding('UTF-8');
