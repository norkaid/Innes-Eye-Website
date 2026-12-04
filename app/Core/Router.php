<?php

namespace App\Core;

/**
 * Routes are declared in routes/*.php:
 *
 *   $router->get('/services/{slug}', [ServiceController::class, 'show'])->name('services.show');
 *   $router->group(['prefix' => '/admin', 'name' => 'admin.', 'middleware' => ['auth', 'staff']], function (Router $r) {
 *       $r->patch('/appointments/{id}', [AppointmentController::class, 'update'], ['can:appointments.manage'])->name('appointments.update');
 *   });
 *
 * Parameters match [^/]+ unless a pattern is given with ->where('id', '\d+').
 * Controller methods receive (Request $request, ...route parameters as strings).
 */
class Router
{
    /** @var list<Route> */
    private array $routes = [];

    /** @var array<string,Route> */
    private array $named = [];

    private array $groupStack = [];

    public function get(string $path, callable|array $action, array $middleware = []): Route
    {
        return $this->add(['GET', 'HEAD'], $path, $action, $middleware);
    }

    public function post(string $path, callable|array $action, array $middleware = []): Route
    {
        return $this->add(['POST'], $path, $action, $middleware);
    }

    public function put(string $path, callable|array $action, array $middleware = []): Route
    {
        return $this->add(['PUT'], $path, $action, $middleware);
    }

    public function patch(string $path, callable|array $action, array $middleware = []): Route
    {
        return $this->add(['PATCH'], $path, $action, $middleware);
    }

    public function delete(string $path, callable|array $action, array $middleware = []): Route
    {
        return $this->add(['DELETE'], $path, $action, $middleware);
    }

    /** @param array{prefix?:string,name?:string,middleware?:list<string>} $attributes */
    public function group(array $attributes, callable $routes): void
    {
        $this->groupStack[] = $attributes;
        $routes($this);
        array_pop($this->groupStack);
    }

    private function add(array $methods, string $path, callable|array $action, array $middleware): Route
    {
        $prefix = '';
        $namePrefix = '';
        $groupMiddleware = [];
        foreach ($this->groupStack as $g) {
            $prefix .= rtrim($g['prefix'] ?? '', '/');
            $namePrefix .= $g['name'] ?? '';
            $groupMiddleware = array_merge($groupMiddleware, $g['middleware'] ?? []);
        }
        $full = '/'.trim($prefix.'/'.trim($path, '/'), '/');
        $route = new Route($this, $methods, $full, $action, array_merge($groupMiddleware, $middleware), $namePrefix);
        $this->routes[] = $route;

        return $route;
    }

    /** @internal called by Route::name() */
    public function registerName(string $name, Route $route): void
    {
        $this->named[$name] = $route;
    }

    /** @return array{0:Route,1:array<string,string>}|null */
    public function match(string $method, string $path, bool &$methodNotAllowed = false): ?array
    {
        $methodNotAllowed = false;
        foreach ($this->routes as $route) {
            $params = $route->matches($path);
            if ($params === null) {
                continue;
            }
            if (in_array($method, $route->methods, true)) {
                return [$route, $params];
            }
            $methodNotAllowed = true;
        }

        return null;
    }

    public function has(string $name): bool
    {
        return isset($this->named[$name]);
    }

    /**
     * URL for a named route. Parameters fill {placeholders} in order (list) or by name (assoc);
     * any left over become the query string.
     */
    public function url(string $name, array|string|int $params = [], bool $absolute = true): string
    {
        $route = $this->named[$name] ?? throw new \InvalidArgumentException("Route [{$name}] is not defined.");
        $params = is_array($params) ? $params : [$params];
        $path = preg_replace_callback('/\{(\w+)\}/', function ($m) use (&$params) {
            if (array_key_exists($m[1], $params)) {
                $v = $params[$m[1]];
                unset($params[$m[1]]);
            } else {
                $key = array_key_first(array_filter($params, fn ($k) => is_int($k), ARRAY_FILTER_USE_KEY));
                if ($key === null) {
                    throw new \InvalidArgumentException("Missing parameter {$m[1]} for route.");
                }
                $v = $params[$key];
                unset($params[$key]);
            }
            if ($v instanceof Model) {
                $v = $v->getKey();
            }

            return rawurlencode((string) $v);
        }, $route->path);
        $query = array_filter($params, fn ($v) => $v !== null && $v !== '');

        return ($absolute ? url($path) : $path).($query ? '?'.http_build_query($query) : '');
    }

    /** @return list<Route> */
    public function routes(): array
    {
        return $this->routes;
    }
}
