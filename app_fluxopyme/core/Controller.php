<?php
declare(strict_types=1);

/**
 * Controlador base. Por defecto exige sesión iniciada y empresa activa.
 */
abstract class Controller
{
    /** Exigir usuario autenticado */
    protected bool $requiereAuth = true;
    /** Exigir empresa activa seleccionada */
    protected bool $requiereEmpresa = true;

    public function __construct()
    {
        if ($this->requiereAuth) {
            Auth::requireLogin();
            if ($this->requiereEmpresa) {
                Auth::requireEmpresa();
            }
        }
    }

    protected function view(string $view, array $data = [], ?string $layout = 'main'): void
    {
        View::render($view, $data, $layout);
    }

    protected function authorize(string $permiso): void
    {
        Auth::authorize($permiso);
    }

    /** Exige método POST y token CSRF válido. */
    protected function requirePost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            View::error(405);
            exit;
        }
        Csrf::verify();
    }

    protected function redirect(string $route, array $params = []): never
    {
        header('Location: ' . url($route, $params));
        exit;
    }

    /** Redirige al formulario conservando lo escrito y los errores. */
    protected function backWithErrors(array $errors, string $route, array $params = []): never
    {
        $input = $_POST;
        unset($input['_csrf'], $input['password'], $input['password_confirmacion']);
        $_SESSION['_old'] = $input;
        $_SESSION['_errors'] = $errors;
        flash('danger', 'Revise los campos marcados en el formulario.');
        $this->redirect($route, $params);
    }

    protected function input(string $key, mixed $default = null): mixed
    {
        $v = $_POST[$key] ?? $default;
        return is_string($v) ? trim($v) : $v;
    }

    protected function query(string $key, mixed $default = null): mixed
    {
        $v = $_GET[$key] ?? $default;
        return is_string($v) ? trim($v) : $v;
    }

    protected function queryInt(string $key, int $default = 0): int
    {
        $v = $_GET[$key] ?? null;
        return is_numeric($v) ? (int) $v : $default;
    }

    protected function inputInt(string $key, int $default = 0): int
    {
        $v = $_POST[$key] ?? null;
        return is_numeric($v) ? (int) $v : $default;
    }

    protected function empresaId(): int
    {
        return (int) Auth::empresaId();
    }

    protected function json(mixed $data, int $code = 200): never
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /** Muestra 404 si el registro no existe o no pertenece a la empresa activa. */
    protected function orFail(?array $row): array
    {
        if ($row === null) {
            View::error(404);
            exit;
        }
        return $row;
    }
}
