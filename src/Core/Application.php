<?php

declare(strict_types=1);

namespace App\Core;

use App\Security\SecurityManager;

/**
 * Main Application Class
 * Handles request routing and response handling
 */
class Application
{
    private Container $container;
    private Router $router;
    private SecurityManager $security;

    public function __construct(Container $container)
    {
        $this->container = $container;
        $this->router = $container->get('router');
        $this->security = $container->get('security');
        
        $this->initializeSecurity();
    }

    private function initializeSecurity(): void
    {
        $this->security->setSecurityHeaders();
    }

    public function run(): void
    {
        try {
            $method = $_SERVER['REQUEST_METHOD'];
            $uri = $_SERVER['REQUEST_URI'];
            
            // Strip the base path for XAMPP subdirectory
            $basePath = '/sansouci-desk-v2-refactored/public';
            if (strpos($uri, $basePath) === 0) {
                $path = substr($uri, strlen($basePath));
            } else {
                $path = parse_url($uri, PHP_URL_PATH);
            }
            
            // Default to / if empty
            if (empty($path) || $path === '') {
                $path = '/';
            }
            
            $route = $this->router->resolve($method, $path);
            
            if (!$route) {
                $this->handle404();
                return;
            }

            $request = new Request($_GET, $_POST, $_FILES, $_SERVER, $_SESSION ?? []);
            $response = $this->executeController($route, $request);
            $this->sendResponse($response);
            
        } catch (\Throwable $e) {
            $this->handleError($e);
        }
    }

    private function executeController(array $route, Request $request): Response
    {
        [$controllerClass, $method] = $route['handler'];
        
        $controller = new $controllerClass($this->container);
        
        if ($request->getMethod() === 'POST' && !$this->validateCsrf($request)) {
            throw new \Exception('CSRF token validation failed');
        }
        
        return $controller->$method($request);
    }

    private function validateCsrf(Request $request): bool
    {
        $token = $request->post('csrf_token') ?? $request->header('X-CSRF-TOKEN');
        if (!$token) return false;
        
        return $this->security->validateCsrfToken($token);
    }

    private function sendResponse(Response $response): void
    {
        foreach ($response->getHeaders() as $name => $value) {
            header("{$name}: {$value}");
        }
        
        http_response_code($response->getStatusCode());
        echo $response->getContent();
    }

    private function handle404(): void
    {
        http_response_code(404);
        echo "404 - Page Not Found";
    }

    private function handleError(\Throwable $e): void
    {
        error_log($e->getMessage() . "\n" . $e->getTraceAsString());
        
        if ($_ENV['APP_DEBUG'] ?? false) {
            echo "<pre>{$e->getMessage()}\n{$e->getTraceAsString()}</pre>";
        } else {
            http_response_code(500);
            echo "500 - Internal Server Error";
        }
    }

    public function getContainer(): Container
    {
        return $this->container;
    }
}