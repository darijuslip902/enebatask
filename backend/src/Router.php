<?php

namespace App;

/**
 * Minimal router: maps "METHOD /path/{param}" to a callable.
 * Example: $router->get('/api/products/{slug}', [$controller, 'show']);
 */
class Router
{
    private array $routes = [];

    public function get(string $pattern, callable $handler): void
    {
        $this->routes[] = ['GET', $pattern, $handler];
    }

    public function post(string $pattern, callable $handler): void
    {
        $this->routes[] = ['POST', $pattern, $handler];
    }

    public function dispatch(Request $request): Response
    {
        foreach ($this->routes as [$method, $pattern, $handler]) {
            // Turn "/api/products/{slug}" into the regex "#^/api/products/(?P<slug>[^/]+)$#"
            $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $pattern) . '$#';
            if ($method === $request->method && preg_match($regex, $request->path, $matches)) {
                $request->params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                return $handler($request);
            }
        }
        throw new HttpException(404, 'Endpoint not found');
    }
}
