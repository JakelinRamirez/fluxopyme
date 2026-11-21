<?php
declare(strict_types=1);

/**
 * Autenticación, control de acceso basado en roles (RBAC) y empresa activa.
 */
final class Auth
{
    private static ?array $user = null;
    private static ?array $permisos = null;
    private static ?array $empresas = null;

    /** @return array{0: bool, 1: string} */
    public static function attempt(string $email, string $password): array
    {
        $generic = 'Correo o contraseña incorrectos.';
        $user = DB::one('SELECT * FROM usuarios WHERE email = ?', [mb_strtolower(trim($email))]);

        if ($user === null) {
            // Igualar el tiempo de respuesta para no revelar si el correo existe
            password_verify($password, '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
            Auditoria::registrar('Seguridad', 'LOGIN_FALLIDO', 'Correo no registrado: ' . mb_substr($email, 0, 100));
            return [false, $generic];
        }
        if ((int) $user['estado'] !== 1) {
            return [false, 'La cuenta está desactivada. Contacte al administrador.'];
        }
        if ($user['bloqueado_hasta'] !== null && strtotime($user['bloqueado_hasta']) > time()) {
            return [false, 'Cuenta bloqueada temporalmente por intentos fallidos. Intente después de las '
                . date('H:i', strtotime($user['bloqueado_hasta'])) . '.'];
        }
        if (!password_verify($password, $user['password_hash'])) {
            $intentos = (int) $user['intentos_fallidos'] + 1;
            if ($intentos >= LOGIN_MAX_INTENTOS) {
                DB::exec(
                    'UPDATE usuarios SET intentos_fallidos = 0, bloqueado_hasta = DATE_ADD(NOW(), INTERVAL ? MINUTE) WHERE id_usuario = ?',
                    [LOGIN_BLOQUEO_MIN, (int) $user['id_usuario']]
                );
                Auditoria::registrar('Seguridad', 'BLOQUEO', 'Cuenta bloqueada: ' . $user['email'], (int) $user['id_usuario']);
                return [false, 'Demasiados intentos fallidos. La cuenta se bloqueó por ' . LOGIN_BLOQUEO_MIN . ' minutos.'];
            }
            DB::exec('UPDATE usuarios SET intentos_fallidos = ? WHERE id_usuario = ?', [$intentos, (int) $user['id_usuario']]);
            Auditoria::registrar('Seguridad', 'LOGIN_FALLIDO', 'Contraseña incorrecta: ' . $user['email'], (int) $user['id_usuario']);
            $restantes = LOGIN_MAX_INTENTOS - $intentos;
            return [false, $generic . " Intentos restantes: $restantes."];
        }

        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            DB::exec('UPDATE usuarios SET password_hash = ? WHERE id_usuario = ?',
                [password_hash($password, PASSWORD_DEFAULT), (int) $user['id_usuario']]);
        }

        session_regenerate_id(true);
        $_SESSION = [];
        $_SESSION['uid'] = (int) $user['id_usuario'];
        $_SESSION['last_activity'] = time();
        DB::exec('UPDATE usuarios SET intentos_fallidos = 0, bloqueado_hasta = NULL, ultimo_acceso = NOW() WHERE id_usuario = ?',
            [(int) $user['id_usuario']]);

        self::$user = null;
        $empresas = self::empresas();
        if ($empresas) {
            $_SESSION['empresa_id'] = (int) $empresas[0]['id_empresa'];
        }
        Auditoria::registrar('Seguridad', 'LOGIN', 'Inicio de sesión');
        return [true, ''];
    }

    public static function logout(): void
    {
        if (self::check()) {
            Auditoria::registrar('Seguridad', 'LOGOUT', 'Cierre de sesión');
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        return isset($_SESSION['uid']) ? (int) $_SESSION['uid'] : null;
    }

    public static function user(): ?array
    {
        if (self::$user !== null) {
            return self::$user;
        }
        if (empty($_SESSION['uid'])) {
            return null;
        }
        $u = DB::one(
            'SELECT u.id_usuario, u.id_rol, u.nombre, u.email, u.estado, u.ultimo_acceso, r.nombre AS rol
             FROM usuarios u JOIN roles r ON r.id_rol = u.id_rol WHERE u.id_usuario = ?',
            [(int) $_SESSION['uid']]
        );
        if ($u === null || (int) $u['estado'] !== 1) {
            $_SESSION = [];
            return null;
        }
        return self::$user = $u;
    }

    public static function esAdmin(): bool
    {
        return (int) (self::user()['id_rol'] ?? 0) === 1;
    }

    public static function esAdminEmpresa(): bool
    {
        return !self::esAdmin() && self::can('usuarios.empresa');
    }

    /** Solo el Administrador General (o usuarios con >1 empresa asignada) pueden cambiar de empresa. */
    public static function puedeCambiarEmpresa(): bool
    {
        return self::esAdmin() || count(self::empresas()) > 1;
    }

    public static function canAny(array $permisos): bool
    {
        foreach ($permisos as $p) {
            if (self::can($p)) {
                return true;
            }
        }
        return false;
    }

    public static function can(string $permiso): bool
    {
        if (!self::check()) {
            return false;
        }
        if (self::$permisos === null) {
            self::$permisos = array_flip(DB::column(
                'SELECT p.clave FROM rol_permiso rp JOIN permisos p ON p.id_permiso = rp.id_permiso WHERE rp.id_rol = ?',
                [(int) self::user()['id_rol']]
            ));
        }
        return isset(self::$permisos[$permiso]);
    }

    public static function authorize(string $permiso): void
    {
        if (!self::can($permiso)) {
            Auditoria::registrar('Seguridad', 'ACCESO_DENEGADO', "Permiso requerido: $permiso");
            View::error(403);
            exit;
        }
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
                $_SESSION['_intended'] = $_SERVER['REQUEST_URI'] ?? null;
            }
            header('Location: ' . url('auth/login'));
            exit;
        }
        $last = (int) ($_SESSION['last_activity'] ?? 0);
        if ($last > 0 && time() - $last > SESSION_TIMEOUT) {
            self::logout();
            session_start();
            flash('warning', 'Su sesión expiró por inactividad. Ingrese nuevamente.');
            header('Location: ' . url('auth/login'));
            exit;
        }
        $_SESSION['last_activity'] = time();
    }

    public static function requireEmpresa(): void
    {
        if (self::empresaId() !== null) {
            return;
        }
        if (self::can('empresas.gestionar')) {
            flash('info', 'Registre o active una empresa para comenzar a trabajar.');
            header('Location: ' . url('empresa/index'));
            exit;
        }
        View::error(403, 'Su usuario no tiene empresas asignadas. Contacte al administrador.');
        exit;
    }

    /** Empresas a las que el usuario tiene acceso (el administrador ve todas las activas). */
    public static function empresas(): array
    {
        if (self::$empresas !== null) {
            return self::$empresas;
        }
        if (!self::check()) {
            return [];
        }
        if (self::esAdmin()) {
            $rows = DB::all('SELECT id_empresa, nombre_comercial, razon_social FROM empresas WHERE estado = 1 ORDER BY nombre_comercial');
        } else {
            $rows = DB::all(
                'SELECT e.id_empresa, e.nombre_comercial, e.razon_social FROM empresas e
                 JOIN usuario_empresa ue ON ue.id_empresa = e.id_empresa
                 WHERE ue.id_usuario = ? AND e.estado = 1 ORDER BY e.nombre_comercial',
                [self::id()]
            );
        }
        return self::$empresas = $rows;
    }

    public static function puedeAccederEmpresa(int $idEmpresa): bool
    {
        foreach (self::empresas() as $e) {
            if ((int) $e['id_empresa'] === $idEmpresa) {
                return true;
            }
        }
        return false;
    }

    public static function empresaId(): ?int
    {
        $id = isset($_SESSION['empresa_id']) ? (int) $_SESSION['empresa_id'] : null;
        if ($id !== null && self::puedeAccederEmpresa($id)) {
            return $id;
        }
        $empresas = self::empresas();
        if ($empresas) {
            $_SESSION['empresa_id'] = (int) $empresas[0]['id_empresa'];
            return (int) $empresas[0]['id_empresa'];
        }
        unset($_SESSION['empresa_id']);
        return null;
    }

    public static function empresa(): ?array
    {
        $id = self::empresaId();
        if ($id === null) {
            return null;
        }
        static $cache = [];
        return $cache[$id] ??= DB::one(
            'SELECT e.*, s.nombre AS sector FROM empresas e JOIN sectores s ON s.id_sector = e.id_sector WHERE e.id_empresa = ?',
            [$id]
        );
    }

    public static function setEmpresa(int $idEmpresa): bool
    {
        if (!self::puedeAccederEmpresa($idEmpresa)) {
            return false;
        }
        $_SESSION['empresa_id'] = $idEmpresa;
        return true;
    }

    /** Limpia cachés internas (tras crear empresas o cambiar asignaciones). */
    public static function refresh(): void
    {
        self::$empresas = null;
        self::$permisos = null;
        self::$user = null;
    }
}
