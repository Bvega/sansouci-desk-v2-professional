<?php

declare(strict_types=1);

namespace App\Core;

/**
 * HTTP Request Class
 * Encapsulates request data and provides clean access methods
 */
class Request
{
    private array $get;
    private array $post;
    private array $files;
    private array $server;
    private array $session;

    public function __construct(array $get, array $post, array $files, array $server, array $session)
    {
        $this->get = $get;
        $this->post = $post;
        $this->files = $files;
        $this->server = $server;
        $this->session = $session;
    }

    public function get(string $key, $default = null)
    {
        return $this->get[$key] ?? $default;
    }

    public function post(string $key, $default = null)
    {
        return $this->post[$key] ?? $default;
    }

    public function file(string $key): ?array
    {
        return $this->files[$key] ?? null;
    }

    public function header(string $name): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        return $this->server[$key] ?? null;
    }

    public function getMethod(): string
    {
        return $this->server['REQUEST_METHOD'] ?? 'GET';
    }

    public function getPath(): string
    {
        return parse_url($this->server['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    }

    public function isPost(): bool
    {
        return $this->getMethod() === 'POST';
    }

    public function session(string $key, $default = null)
    {
        return $this->session[$key] ?? $default;
    }

    public function all(): array
    {
        return array_merge($this->get, $this->post);
    }
}
