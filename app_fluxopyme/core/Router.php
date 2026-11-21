<?php
declare(strict_types=1);

/**
 * Enrutador (Front Controller): index.php?r=controlador/accion
 * Solo ejecuta métodos públicos declarados en el propio controlador.
 */
final class Router
{
    public static function dispatch(string $route): void
    {
        $route = trim($route, '/');
        if ($route === '') {
            $route = Auth::check() ? 'dashboard/index' : 'home/index';
        }
        if (!preg_match('#^[a-z]+(/[a-zA-Z]+)?$#', $route)) {
            View::error(404);
            return;
        }
        [$name, $action] = array_pad(explode('/', $route, 2), 2, 'index');
        $class = ucfirst($name) . 'Controller';

        if (!is_file(APP_ROOT . "/controllers/$class.php")) {
            View::error(404);
            return;
        }
        $ref = new ReflectionClass($class);
        if ($ref->isAbstract() || !$ref->hasMethod($action) || str_starts_with($action, '_')) {
            View::error(404);
            return;
        }
        $method = $ref->getMethod($action);
        if (!$method->isPublic() || $method->isStatic() || $method->isConstructor()
            || $method->getDeclaringClass()->getName() !== $class) {
            View::error(404);
            return;
        }
        $GLOBALS['__route'] = "$name/$action";
        $controller = new $class();
        $controller->$action();
    }

    public static function current(): string
    {
        return $GLOBALS['__route'] ?? '';
    }
}
