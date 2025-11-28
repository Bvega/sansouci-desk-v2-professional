<?php

$router = $app->getContainer()->get('router');

// Simple test route
$router->get('/', 'App\Controllers\AuthController', 'login');

// Test route to verify routing works
$router->get('/test', 'App\Controllers\AuthController', 'login');