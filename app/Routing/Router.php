<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Routing;

use Warext\MinecraftWeb\Http\HttpException;
use Warext\MinecraftWeb\Http\Middleware\MiddlewareInterface;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;

final class Router
{
    /** @var list<array{methods:list<string>,path:string,regex:string,handler:callable,name:?string,middleware:list<MiddlewareInterface>}> */
    private array $routes = [];

    /** @var array<string,string> */
    private array $namedRoutes = [];

    private string $groupPrefix = '';

    /** @var list<MiddlewareInterface> */
    private array $groupMiddleware = [];

    /** @param list<string> $methods
     *  @param callable(Request,array<string,string>):Response $handler
     *  @param list<MiddlewareInterface> $middleware
     */
    public function add(array $methods, string $path, callable $handler, ?string $name = null, array $middleware = []): void
    {
        $path = '/' . trim($this->groupPrefix . '/' . trim($path, '/'), '/');
        if ($path === '//') {
            $path = '/';
        }

        $quoted = preg_quote($path, '#');
        $regex = preg_replace_callback(
            '/\\\\\{([A-Za-z_][A-Za-z0-9_]*)\\\\\}/',
            static fn(array $m): string => '(?P<' . $m[1] . '>[^/]+)',
            $quoted
        );
        if ($regex === null) {
            throw new \RuntimeException('Unable to compile route.');
        }

        $this->routes[] = [
            'methods' => array_map('strtoupper', $methods),
            'path' => $path,
            'regex' => '#^' . $regex . '/?$#',
            'handler' => $handler,
            'name' => $name,
            'middleware' => [...$this->groupMiddleware, ...$middleware],
        ];

        if ($name !== null) {
            $this->namedRoutes[$name] = $path;
        }
    }

    /** @param callable(Request,array<string,string>):Response $handler
     *  @param list<MiddlewareInterface> $middleware
     */
    public function get(string $path, callable $handler, ?string $name = null, array $middleware = []): void
    {
        $this->add(['GET', 'HEAD'], $path, $handler, $name, $middleware);
    }

    /** @param callable(Request,array<string,string>):Response $handler
     *  @param list<MiddlewareInterface> $middleware
     */
    public function post(string $path, callable $handler, ?string $name = null, array $middleware = []): void
    {
        $this->add(['POST'], $path, $handler, $name, $middleware);
    }

    /** @param array{prefix?:string,middleware?:list<MiddlewareInterface>} $attributes */
    public function group(array $attributes, callable $callback): void
    {
        $oldPrefix = $this->groupPrefix;
        $oldMiddleware = $this->groupMiddleware;

        $this->groupPrefix = rtrim($oldPrefix . '/' . trim((string) ($attributes['prefix'] ?? ''), '/'), '/');
        $this->groupMiddleware = [...$oldMiddleware, ...($attributes['middleware'] ?? [])];

        try {
            $callback($this);
        } finally {
            $this->groupPrefix = $oldPrefix;
            $this->groupMiddleware = $oldMiddleware;
        }
    }

    /** @param array<string,string|int> $params */
    public function url(string $name, array $params = []): string
    {
        if (!isset($this->namedRoutes[$name])) {
            throw new \RuntimeException("Unknown route name: {$name}");
        }

        $path = $this->namedRoutes[$name];
        foreach ($params as $key => $value) {
            $path = str_replace('{' . $key . '}', rawurlencode((string) $value), $path);
        }

        return $path;
    }

    public function dispatch(Request $request): Response
    {
        $pathMatched = false;

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $request->path(), $matches)) {
                continue;
            }
            $pathMatched = true;

            if (!in_array($request->method(), $route['methods'], true)) {
                continue;
            }

            $params = [];
            foreach ($matches as $key => $value) {
                if (is_string($key)) {
                    $params[$key] = $value;
                }
            }

            $core = static fn(Request $req): Response => ($route['handler'])($req, $params);
            $next = array_reduce(
                array_reverse($route['middleware']),
                static fn(callable $next, MiddlewareInterface $middleware): callable =>
                    static fn(Request $req): Response => $middleware->process($req, $next),
                $core
            );

            return $next($request);
        }

        if ($pathMatched) {
            throw new HttpException(405, 'Method not allowed.', 'method_not_allowed');
        }

        throw new HttpException(404, 'Page not found.', 'not_found');
    }
}
