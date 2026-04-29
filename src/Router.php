<?php

declare(strict_types=1);

namespace Maya;

/**
 * Minimal front-router.
 *
 * Routes are registered with get(), post(), or match().
 * The handler can be a closure or 'ControllerClass@method'.
 *
 * Usage in index.php:
 *   $router = new Router();
 *   $router->get('/', 'HomeController@index');
 *   $router->post('/login', 'AuthController@login');
 *   $router->dispatch();
 */
class Router
{
    /** @var array<array{method:string, pattern:string, handler:mixed}> */
    private array $routes = [];

    private string $notFound = 'Maya\Controllers\ErrorController@notFound';

    // -----------------------------------------------------------------------
    // Registration
    // -----------------------------------------------------------------------

    public function get(string $pattern, mixed $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, mixed $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    public function delete(string $pattern, mixed $handler): void
    {
        $this->add('DELETE', $pattern, $handler);
    }

    /** Register a route that matches any HTTP method. */
    public function any(string $pattern, mixed $handler): void
    {
        $this->add('ANY', $pattern, $handler);
    }

    private function add(string $method, string $pattern, mixed $handler): void
    {
        $this->routes[] = compact('method', 'pattern', 'handler');
    }

    public function setNotFound(mixed $handler): void
    {
        $this->notFound = $handler;
    }

    // -----------------------------------------------------------------------
    // Dispatch
    // -----------------------------------------------------------------------

    public function dispatch(): void
    {
        $requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        // Allow POST method override via _method field (for DELETE/PUT in forms)
        if ($requestMethod === 'POST' && isset($_POST['_method'])) {
            $requestMethod = strtoupper($_POST['_method']);
        }

        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $uri = '/' . trim((string) $uri, '/');

        foreach ($this->routes as $route) {
            if ($route['method'] !== 'ANY' && $route['method'] !== $requestMethod) {
                continue;
            }

            $pattern = $this->compilePattern($route['pattern']);

            if (preg_match($pattern, $uri, $matches)) {
                // Named captures become route params
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                $this->call($route['handler'], $params);
                return;
            }
        }

        $this->call($this->notFound, []);
    }

    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    /** Convert URL pattern (/correction/:id) to a named-capture regex. */
    private function compilePattern(string $pattern): string
    {
        $pattern = preg_quote($pattern, '#');
        // :param  → named capture group
        $pattern = preg_replace('#\\\\:([a-zA-Z_][a-zA-Z0-9_]*)#', '(?P<$1>[^/]+)', $pattern);
        return '#^' . $pattern . '$#';
    }

    private function call(mixed $handler, array $params): void
    {
        if (is_callable($handler)) {
            $handler($params);
            return;
        }

        if (is_string($handler) && str_contains($handler, '@')) {
            [$class, $method] = explode('@', $handler, 2);
            // Support short class names (Controllers\Foo) or fully qualified
            if (!str_contains($class, '\\')) {
                $class = 'Maya\\Controllers\\' . $class;
            }
            if (!class_exists($class)) {
                throw new \RuntimeException("Controller class '$class' not found");
            }
            $controller = new $class();
            $controller->$method($params);
            return;
        }

        throw new \InvalidArgumentException('Invalid route handler');
    }
}
