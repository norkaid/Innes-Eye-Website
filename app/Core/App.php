<?php

namespace App\Core;

/**
 * The HTTP kernel: session, global checks, routing, route middleware, controller, error pages.
 */
class App
{
    private static ?Request $request = null;

    private static ?Session $session = null;

    private static ?Router $router = null;

    public static function router(): Router
    {
        if (self::$router === null) {
            $router = new Router();
            foreach (glob(BASE_PATH.'/routes/*.php') ?: [] as $file) {
                (static function (Router $router) use ($file) {
                    require $file;
                })($router);
            }
            self::$router = $router;
        }

        return self::$router;
    }

    public static function request(): Request
    {
        return self::$request ??= new Request('GET', '/', server: ['REMOTE_ADDR' => '127.0.0.1']);
    }

    public static function setRequest(Request $request): void
    {
        self::$request = $request;
    }

    public static function session(): Session
    {
        if (self::$session === null) {
            self::$session = new Session();
            $store = [];
            self::$session->startArray($store);
        }

        return self::$session;
    }

    public static function setSession(Session $session): void
    {
        self::$session = $session;
    }

    /** Handles a web request (index.php). */
    public static function handleWeb(): Response
    {
        $request = Request::capture();
        self::setRequest($request);
        $session = new Session();
        self::setSession($session);
        try {
            $session->startNative();
        } catch (\Throwable) {
            $store = [];
            $session->startArray($store);
        }

        return self::handle($request);
    }

    /** Handles a request with the current session (also used by tests). */
    public static function handle(Request $request): Response
    {
        self::setRequest($request);
        Auth::reset();
        try {
            if (config('app.force_https') && config('app.env') === 'production' && ! $request->isSecure() && $request->isMethod('GET')) {
                return Response::redirect('https://'.($request->server['HTTP_HOST'] ?? parse_url((string) config('app.url'), PHP_URL_HOST)).$request->path.($request->query ? '?'.http_build_query($request->query) : ''), 301);
            }
            $response = self::dispatch($request);
        } catch (ValidationException $e) {
            $response = self::validationResponse($request, $e);
        } catch (HttpException $e) {
            $response = self::errorResponse($request, $e->status, $e->getMessage(), $e->headers);
        } catch (\Throwable $e) {
            ErrorHandler::report($e);
            $response = config('app.debug')
                ? Response::html('<pre style="white-space:pre-wrap;padding:1rem">'.e((string) $e).'</pre>', 500)
                : self::errorResponse($request, 500);
        }

        return Middleware::securityHeaders($request, $response);
    }

    private static function dispatch(Request $request): Response
    {
        $notAllowed = false;
        $match = self::router()->match($request->method === 'HEAD' ? 'GET' : $request->method, $request->path, $notAllowed);
        if (! $match) {
            throw new HttpException($notAllowed ? 405 : 404);
        }
        [$route, $params] = $match;
        $request->routeName = $route->name;
        $request->routeParams = $params;

        // Global checks: deactivated accounts are signed out; forms need a valid CSRF token.
        if ($r = Middleware::logoutInactive($request)) {
            return $r;
        }
        Middleware::verifyCsrf($request);

        foreach ($route->middleware as $mw) {
            if ($r = Middleware::run($mw, $request)) {
                return $r;
            }
        }

        $action = $route->action;
        if (is_array($action)) {
            [$class, $method] = $action;
            $controller = Container::get($class);
            $result = $controller->{$method}($request, ...array_values($params));
        } else {
            $result = $action($request, ...array_values($params));
        }

        return $result instanceof Response ? $result : Response::html((string) $result);
    }

    private static function validationResponse(Request $request, ValidationException $e): Response
    {
        if ($request->expectsJson()) {
            return Response::json(['message' => 'The given data was invalid.', 'errors' => $e->errors], 422);
        }

        return Response::redirect($e->redirectTo ?? back_url())->withErrors($e->errors)->withInput();
    }

    public static function errorResponse(Request $request, int $status, string $message = '', array $headers = []): Response
    {
        $message = $message ?: (HttpException::TEXTS[$status] ?? 'Error');
        if ($request->expectsJson()) {
            $response = Response::json(['message' => $message], $status);
        } else {
            try {
                $response = Response::html(view('errors/error', ['status' => $status, 'message' => $message]), $status);
            } catch (\Throwable $e) {
                ErrorHandler::report($e);
                $response = Response::html('<h1>'.e((string) $status).' '.e($message).'</h1>', $status);
            }
        }
        foreach ($headers as $k => $v) {
            $response->header($k, $v);
        }

        return $response;
    }
}
