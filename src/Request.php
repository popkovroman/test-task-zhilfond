<?php

namespace Framework;

class Request
{
    private string $method;
    private string $uri;
    private array $query = [];
    private array $post = [];
    private array $json = [];
    private array $headers = [];
    private array $attributes = [];

    public function __construct()
    {
        $this->method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $this->uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $this->query = $_GET ?? [];
        $this->headers = $this->parseHeaders();

        if ($this->method === 'POST' || $this->method === 'PUT' || $this->method === 'PATCH') {
            $contentType = $this->header('Content-Type', '');
            
            if (strpos($contentType, 'application/json') !== false) {
                $rawInput = file_get_contents('php://input');
                $this->json = json_decode($rawInput, true) ?? [];
            } else {
                $this->post = $_POST ?? [];
            }
        }
    }

    /**
     * Парсинг заголовков
     * @return array
     */
    private function parseHeaders(): array
    {
        if (function_exists('getallheaders')) {
            return getallheaders() ?? [];
        }

        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (strpos($key, 'HTTP_') === 0) {
                $headerName = str_replace(' ', '-', ucwords(str_replace('_', ' ', strtolower(substr($key, 5)))));
                $headers[$headerName] = $value;
            }
        }

        return $headers;
    }

    /**
     * Получить HTTP метод запроса
     * @return string
     */
    public function getMethod(): string
    {
        return $this->method;
    }

    /**
     * Получить URI запроса
     * @return string
     */
    public function getUri(): string
    {
        return $this->uri;
    }

    /**
     * Получить значение из GET параметров
     * @param string $key
     * @param mixed $default
     */
    public function get(string $key, $default = null)
    {
        return $this->query[$key] ?? $default;
    }

    /**
     * Получить значение из POST параметров
     * @param string $key
     * @param mixed $default
     */
    public function post(string $key, $default = null)
    {
        return $this->post[$key] ?? $default;
    }

    /**
     * Получить значение из JSON тела запроса или POST параметров
     * @param string $key
     * @param mixed $default
     */
    public function input(string $key, $default = null)
    {
        if (!empty($this->json) && isset($this->json[$key])) {
            return $this->json[$key];
        }

        if (isset($this->post[$key])) {
            return $this->post[$key];
        }

        return $this->query[$key] ?? $default;
    }

    /**
     * Получить все GET параметры
     * @return array
     */
    public function allGet(): array
    {
        return $this->query;
    }

    /**
     * Получить все POST параметры
     * @return array
     */
    public function allPost(): array
    {
        return $this->post;
    }

    /**
     * Получить все входные данные
     * @return array
     */
    public function all(): array
    {
        if (!empty($this->json)) {
            return array_merge($this->json, $this->query);
        }

        return array_merge($this->post, $this->query);
    }

    /**
     * Получить значение заголовка
     * @param string $name
     * @param mixed $default
     */
    public function header(string $name, $default = null)
    {
        $nameLower = strtolower($name);
        foreach ($this->headers as $key => $value) {
            if (strtolower($key) === $nameLower) {
                return $value;
            }
        }
        return $default;
    }

    /**
     * Проверить, является ли запрос AJAX
     * @return bool
     */
    public function isAjax(): bool
    {
        return $this->header('X-Requested-With') === 'XMLHttpRequest' ||
               $this->header('Accept') !== null && strpos($this->header('Accept'), 'application/json') !== false;
    }

    /**
     * Проверить, ожидает ли клиент JSON ответ
     * @return bool
     */
    public function wantsJson(): bool
    {
        return $this->isAjax() || strpos($this->header('Accept', ''), 'application/json') !== false;
    }

    /**
     * Получить динамическое свойство (для параметров маршрута)
     * @return mixed|null
     */
    public function __get(string $name)
    {
        return $this->attributes[$name] ?? null;
    }

    /**
     * Установить динамическое свойство (для параметров маршрута)
     * @param mixed $value
     * @param string $name
     * @return void
     */
    public function __set(string $name, $value): void
    {
        $this->attributes[$name] = $value;
    }

    /**
     * Проверить наличие динамического свойства
     * @param string $name
     * @return bool
     */
    public function __isset(string $name): bool
    {
        return isset($this->attributes[$name]);
    }

    /**
     * Удалить динамическое свойство
     * @param string $name
     */
    public function __unset(string $name): void
    {
        unset($this->attributes[$name]);
    }
}
