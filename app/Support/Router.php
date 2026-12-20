<?php

/**
 * GraamSetu Simple Router
 *
 * Matches HTTP method + URI pattern (supports {param} wildcards),
 * extracts named capture groups, and dispatches to a callable handler.
 *
 * Usage (from web.php):
 *   $router = new Router();
 *   $router->get('/services/{slug}', [ServiceController::class, 'show']);
 *   $router->dispatch();
 */

declare(strict_types=1);

namespace App\Support;

class Router
{
    /** @var array<int, array{method: string, pattern: string, regex: string, params: list<string>, handler: callable}> */
    private array $routes = [];

    /**
     * Register a route for any HTTP method.
     *
     * @param string   $method   Uppercase HTTP method (GET, POST, …)
     * @param string   $pattern  URI pattern, e.g. /services/{slug}
     * @param callable $handler  Any PHP callable: closure, [ClassName, 'method'], etc.
     */
    public function add(string $method, string $pattern, callable $handler): void
    {
        [$regex, $params] = $this->compilePattern($pattern);

        $this->routes[] = [
            'method'  => strtoupper($method),
            'pattern' => $pattern,
            'regex'   => $regex,
            'params'  => $params,
            'handler' => $handler,
        ];
    }

    /**
     * Shorthand for GET routes.
     */
    public function get(string $pattern, callable $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    /**
     * Shorthand for POST routes.
     */
    public function post(string $pattern, callable $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    /**
     * Dispatch the current request against registered routes.
     *
     * Extracts the URI path (stripping the base prefix set in config),
     * iterates routes, and calls the matching handler with any captured
     * {param} values.  Falls back to calling the $notFoundHandler if
     * no route matches, or $forbiddenHandler if auth fails.
     *
     * @param callable|null $notFoundHandler  Called when no route matches (404)
     * @param callable|null $forbiddenHandler Called when auth check fails  (403)
     */
    public function dispatch(
        ?callable $notFoundHandler  = null,
        ?callable $forbiddenHandler = null
    ): void {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $uri    = $this->currentPath();

        foreach ($this->routes as $route) {
            // Method must match
            if ($route['method'] !== $method) {
                continue;
            }

            // Try to match the regex pattern
            if (!preg_match($route['regex'], $uri, $matches)) {
                continue;
            }

            // Build named-parameter array from capture groups
            $args = [];
            foreach ($route['params'] as $name) {
                $args[] = isset($matches[$name]) ? urldecode($matches[$name]) : '';
            }

            // Route matched — invoke handler
            call_user_func_array($route['handler'], $args);
            return;
        }

        // No route matched
        if ($notFoundHandler !== null) {
            call_user_func($notFoundHandler);
        } else {
            http_response_code(404);
            echo '<h1>404 – Page Not Found</h1>';
        }
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    /**
     * Convert a route pattern like /businesses/{id}/edit into a named-capture
     * regex and a list of parameter names.
     *
     * @return array{0: string, 1: list<string>}
     */
    private function compilePattern(string $pattern): array
    {
        $params = [];

        // Replace {param} tokens with named capture groups
        $escaped = preg_replace_callback(
            '/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/',
            static function (array $m) use (&$params): string {
                $params[] = $m[1];
                return '(?P<' . $m[1] . '>[^/]+)';
            },
            $pattern
        );

        // Use # as delimiter to avoid escaping forward slashes
        $regex = '#^' . $escaped . '/?$#';

        return [$regex, $params];
    }

    /**
     * Return the URI path stripped of the application base prefix.
     *
     * The base prefix is the sub-directory under which the app lives,
     * e.g. "/graamsetu/public".  It is read from APP_BASE_PATH if defined,
     * otherwise derived from SCRIPT_NAME.
     */
    private function currentPath(): string
    {
        $requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $requestUri = rawurldecode($requestUri ?? '/');

        // Determine the base path (e.g. /graamsetu/public)
        if (defined('APP_BASE_PATH')) {
            $base = rtrim(APP_BASE_PATH, '/');
        } else {
            // Derive from SCRIPT_NAME: /graamsetu/public/index.php → /graamsetu/public
            $base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
        }

        // Strip the base from the request URI
        if ($base !== '' && str_starts_with($requestUri, $base)) {
            $path = substr($requestUri, strlen($base));
        } else {
            $path = $requestUri;
        }

        // Normalise: always starts with /, never has a trailing slash (except root)
        $path = '/' . ltrim($path, '/');
        if ($path !== '/' && str_ends_with($path, '/')) {
            $path = rtrim($path, '/');
        }

        return $path;
    }
}
