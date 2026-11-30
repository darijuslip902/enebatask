<?php

namespace App;

/** Thrown anywhere in the app to stop and return an error JSON response. */
class HttpException extends \Exception
{
    public function __construct(public int $status, string $message, public array $extra = [])
    {
        parent::__construct($message);
    }
}

/** A tiny wrapper around the incoming HTTP request. */
class Request
{
    public function __construct(
        public string $method,
        public string $path,
        public array $query = [],
        public array $body = [],
        public array $cookies = [],
        public array $headers = [],
        public array $params = [],   // values taken from the URL, e.g. {slug}
    ) {
    }

    public static function fromGlobals(): self
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $raw = file_get_contents('php://input') ?: '';
        $body = $raw !== '' ? json_decode($raw, true) : [];

        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $headers[strtolower(str_replace('_', '-', substr($key, 5)))] = $value;
            }
        }
        if (isset($_SERVER['CONTENT_TYPE'])) {
            $headers['content-type'] = $_SERVER['CONTENT_TYPE'];
        }

        return new self(
            strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            rtrim($path, '/') ?: '/',
            $_GET,
            is_array($body) ? $body : [],
            $_COOKIE,
            $headers,
        );
    }

    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $default;
    }
}

/** A JSON response. Cookies are collected here and sent at the end. */
class Response
{
    public array $cookies = [];

    public function __construct(public mixed $data = null, public int $status = 200)
    {
    }

    public static function json(mixed $data, int $status = 200): self
    {
        return new self($data, $status);
    }

    public function withCookie(string $name, string $value, int $expires): self
    {
        $this->cookies[] = [$name, $value, $expires];
        return $this;
    }

    public function send(): void
    {
        http_response_code($this->status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        foreach ($this->cookies as [$name, $value, $expires]) {
            setcookie($name, $value, [
                'expires'  => $expires,
                'path'     => '/',
                'httponly' => true,                        // JavaScript cannot read the cookie
                'secure'   => Config::cookieSecure(),      // only over HTTPS in production
                'samesite' => Config::cookieSameSite(),
            ]);
        }
        echo json_encode($this->data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}

/** Settings read from environment variables. */
class Config
{
    public static function cookieSecure(): bool
    {
        return filter_var(getenv('COOKIE_SECURE') ?: 'false', FILTER_VALIDATE_BOOLEAN);
    }

    /** "Lax" when frontend and API share one domain; "None" only for a split deploy. */
    public static function cookieSameSite(): string
    {
        return getenv('COOKIE_SAMESITE') ?: 'Lax';
    }

    /** Comma separated list of allowed frontend origins (only needed for a split deploy). */
    public static function allowedOrigins(): array
    {
        $value = getenv('CORS_ORIGINS') ?: '';
        return array_values(array_filter(array_map('trim', explode(',', $value))));
    }
}
