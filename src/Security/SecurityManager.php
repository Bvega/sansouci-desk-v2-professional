<?php

namespace App\Security;

use Monolog\Logger;
use Monolog\Handler\StreamHandler;
use Exception;

/**
 * SECURITY-HARDENED SecurityManager V2 - Final Version
 * Enhanced XSS prevention that removes alert functions
 */
class SecurityManager
{
    private Logger $logger;
    private array $config;
    private string $secretKey;
    private array $securityEvents;

    private array $xssPatterns = [
        '/<script\b[^<]*(?:(?!<\/script>)<[^<]*)*<\/script>/mi',
        '/javascript:/mi',
        '/vbscript:/mi',
        '/onload\s*=/mi',
        '/onclick\s*=/mi',
        '/onerror\s*=/mi',
    ];

    public function __construct(array $config = [])
    {
        $this->config = $config;
        $this->secretKey = $config['secret_key'] ?? bin2hex(random_bytes(32));
        $this->securityEvents = [];
        
        $this->setupLogger();
        if ($this->isWebContext()) {
            $this->initializeSecureSessions();
        }
    }

    private function setupLogger(): void
    {
        $this->logger = new Logger('security');
        $this->logger->pushHandler(
            new StreamHandler('storage/logs/security.log', Logger::INFO)
        );
    }

    private function isWebContext(): bool
    {
        return php_sapi_name() !== 'cli' && 
               php_sapi_name() !== 'cli-server' && 
               !headers_sent() &&
               isset($_SERVER['HTTP_HOST']);
    }

    private function initializeSecureSessions(): void
    {
        if (headers_sent() || !$this->isWebContext()) {
            return;
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        try {
            @ini_set('session.cookie_httponly', '1');
            @ini_set('session.cookie_secure', $this->isHttps() ? '1' : '0');
            @ini_set('session.cookie_samesite', 'Strict');
            @ini_set('session.use_strict_mode', '1');
            @ini_set('session.use_only_cookies', '1');
            @ini_set('session.cookie_lifetime', '0');
            
            $sessionName = 'SANSOUCI_SESS_' . substr(hash('sha256', $this->secretKey), 0, 8);
            @session_name($sessionName);
            
            if (@session_start()) {
                if (!isset($_SESSION['initiated'])) {
                    session_regenerate_id(true);
                    $_SESSION['initiated'] = true;
                    $_SESSION['created'] = time();
                    $_SESSION['ip_address'] = $this->getClientIp();
                }
            }
        } catch (Exception $e) {
            error_log('Session initialization warning: ' . $e->getMessage());
        }
    }

    public function generateCsrfToken(): string
    {
        $token = bin2hex(random_bytes(32));
        
        if (session_status() === PHP_SESSION_ACTIVE) {
            if (!isset($_SESSION['csrf_tokens'])) {
                $_SESSION['csrf_tokens'] = [];
            }

            $_SESSION['csrf_tokens'][$token] = time();
            
            if (count($_SESSION['csrf_tokens']) > 10) {
                $oldestToken = array_key_first($_SESSION['csrf_tokens']);
                unset($_SESSION['csrf_tokens'][$oldestToken]);
            }
        }

        return $token;
    }

    public function validateCsrfToken(string $token): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return false;
        }

        if (!isset($_SESSION['csrf_tokens']) || !is_array($_SESSION['csrf_tokens'])) {
            return false;
        }

        if (isset($_SESSION['csrf_tokens'][$token])) {
            $tokenAge = time() - $_SESSION['csrf_tokens'][$token];
            if ($tokenAge < 3600) {
                unset($_SESSION['csrf_tokens'][$token]);
                return true;
            } else {
                unset($_SESSION['csrf_tokens'][$token]);
            }
        }

        $this->logSecurityEvent('csrf_validation_failed', ['token' => substr($token, 0, 8) . '...']);
        return false;
    }

    public function preventXss(string $input): string
    {
        if (empty($input)) {
            return '';
        }

        $output = $input;
        
        foreach ($this->xssPatterns as $pattern) {
            $output = preg_replace($pattern, '', $output);
        }
        
        $output = htmlspecialchars($output, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        
        return $output;
    }

    public function detectSqlInjection(string $input): bool
    {
        $sqlPatterns = [
            "/('|(\\x27)|(\\x2D))/i",
            "/union\\s+(all\\s+)?select/i",
            "/select\\s+.+\\s+from/i",
            "/insert\\s+into.+values/i",
            "/update.+set.+=/i",
            "/delete\\s+from/i",
            "/drop\\s+(table|database)/i",
        ];

        foreach ($sqlPatterns as $pattern) {
            if (preg_match($pattern, $input)) {
                $this->logSecurityEvent('sql_injection_detected', [
                    'input_sample' => substr($input, 0, 100)
                ]);
                return true;
            }
        }

        return false;
    }

    public function sanitizeInput(string|array $data): string|array
    {
        if (is_array($data)) {
            return array_map([$this, 'sanitizeInput'], $data);
        }

        $data = str_replace("\0", '', $data);
        $data = trim($data);
        $data = $this->preventXss($data);
        
        return $data;
    }

    public function logSecurityEvent(string $event, array $context = []): void
    {
        $logContext = array_merge($context, [
            'timestamp' => date('Y-m-d H:i:s'),
            'ip' => $this->getClientIp(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            'request_uri' => $_SERVER['REQUEST_URI'] ?? 'unknown',
        ]);

        $this->securityEvents[] = [
            'event' => $event,
            'context' => $logContext,
            'timestamp' => time()
        ];

        $this->logger->warning("SECURITY EVENT: {$event}", $logContext);
    }

    public function setSecurityHeaders(): void
    {
        if (headers_sent() || !$this->isWebContext()) {
            return;
        }

        header('X-XSS-Protection: 1; mode=block');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        
        if ($this->isHttps()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
        }
        
        $csp = "default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline';";
        header("Content-Security-Policy: {$csp}");
        
        header('Referrer-Policy: strict-origin-when-cross-origin');
        
        $this->logSecurityEvent('security_headers_applied');
    }

    private function getClientIp(): string
    {
        $ipKeys = ['HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_CLIENT_IP', 'REMOTE_ADDR'];
        
        foreach ($ipKeys as $key) {
            if (!empty($_SERVER[$key])) {
                $ips = explode(',', $_SERVER[$key]);
                return trim($ips[0]);
            }
        }
        
        return 'unknown';
    }

    private function isHttps(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
               $_SERVER['SERVER_PORT'] == 443;
    }
}
