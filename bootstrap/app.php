<?php
require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Application;
use App\Core\Container;
use App\Core\Router;
use App\Core\Database;
use App\Security\SecurityManager;

// Load environment variables if file exists
if (file_exists(__DIR__ . '/../.env')) {
    $lines = file(__DIR__ . '/../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '=') !== false && $line[0] !== '#') {
            list($key, $value) = explode('=', $line, 2);
            $_ENV[trim($key)] = trim($value);
        }
    }
}

$container = new Container();

$container->register('config', function() {
    return [
        'app' => require __DIR__ . '/../config/app.php',
        'database' => require __DIR__ . '/../config/database.php'
    ];
});

$container->register('database', function($container) {
    $config = $container->get('config')['database'];
    return new Database($config);
});

$container->register('security', function() {
    return new SecurityManager([
        'secret_key' => $_ENV['APP_KEY'] ?? 'default-key'
    ]);
});

$container->register('router', function() {
    return new Router();
});

$app = new Application($container);
require __DIR__ . '/../config/routes.php';
return $app;
