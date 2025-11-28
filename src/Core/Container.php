<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Simple Dependency Injection Container
 * Manages service registration and resolution
 */
class Container
{
    private array $services = [];
    private array $instances = [];

    public function register(string $name, callable $factory): void
    {
        $this->services[$name] = $factory;
    }

    public function get(string $name): mixed
    {
        if (isset($this->instances[$name])) {
            return $this->instances[$name];
        }

        if (!isset($this->services[$name])) {
            throw new \Exception("Service '{$name}' not found");
        }

        $factory = $this->services[$name];
        $instance = $factory($this);
        $this->instances[$name] = $instance;

        return $instance;
    }

    public function has(string $name): bool
    {
        return isset($this->services[$name]);
    }

    public function instance(string $name, mixed $instance): void
    {
        $this->instances[$name] = $instance;
    }
}
