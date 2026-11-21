<?php
declare(strict_types=1);

/**
 * Renderizado de vistas con layout.
 */
final class View
{
    public static function render(string $view, array $data = [], ?string $layout = 'main'): void
    {
        $file = APP_ROOT . '/views/' . $view . '.php';
        if (!preg_match('#^[a-z_/]+$#', $view) || !is_file($file)) {
            throw new RuntimeException("Vista no encontrada: $view");
        }
        $data['titulo'] ??= APP_NAME;
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        $content = ob_get_clean();

        if ($layout === null) {
            echo $content;
        } else {
            require APP_ROOT . '/views/layouts/' . $layout . '.php';
        }
        unset($_SESSION['_old'], $_SESSION['_errors']);
    }

    public static function error(int $code, ?string $detalle = null): void
    {
        $mensajes = [
            403 => ['Acceso denegado', 'No tiene permiso para acceder a esta sección.'],
            404 => ['Página no encontrada', 'El recurso solicitado no existe o no pertenece a la empresa activa.'],
            405 => ['Método no permitido', 'La operación solicitada no es válida.'],
            419 => ['Sesión expirada', 'El formulario expiró por seguridad. Vuelva a intentarlo.'],
            500 => ['Error interno', 'Ocurrió un error inesperado. Intente nuevamente.'],
        ];
        [$titulo, $mensaje] = $mensajes[$code] ?? ['Error', 'Ocurrió un error.'];
        if (!headers_sent()) {
            http_response_code($code);
        }
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        $layout = (PHP_SAPI !== 'cli' && Auth::check() && $code !== 500) ? 'main' : 'auth';
        try {
            self::render('errors/error', compact('code', 'titulo', 'mensaje', 'detalle') + ['titulo' => $titulo], $layout);
        } catch (Throwable $e) {
            echo '<h1>' . e($titulo) . '</h1><p>' . e($mensaje) . '</p>';
        }
    }
}
