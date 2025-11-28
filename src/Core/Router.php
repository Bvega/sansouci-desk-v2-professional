<?php

declare(strict_types=1);

namespace App\Core;

class Router
{
    private array $routes = [];

    public function get(string $path, string $controller, string $method): void
    {
        $this->routes['GET'][$path] = [$controller, $method];
    }

    public function post(string $path, string $controller, string $method): void
    {
        $this->routes['POST'][$path] = [$controller, $method];
    }

    public function put(string $path, string $controller, string $method): void
    {
        $this->routes['PUT'][$path] = [$controller, $method];
    }

    public function delete(string $path, string $controller, string $method): void
    {
        $this->routes['DELETE'][$path] = [$controller, $method];
    }

    public function resolve(string $httpMethod, string $path): ?array
    {
        if (isset($this->routes[$httpMethod][$path])) {
            return ['handler' => $this->routes[$httpMethod][$path]];
        }
        
        return null;
    }
}