<?php
declare(strict_types=1);

// Простой PSR-4 автозагрузчик для пространства имён KomfortOtdyh\
spl_autoload_register(static function (string $class): void {
    $prefix = 'KomfortOtdyh\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . str_replace('\\', DIRECTORY_SEPARATOR, $relative) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

use KomfortOtdyh\Controllers\BookingController;
use KomfortOtdyh\Controllers\ClientController;
use KomfortOtdyh\Controllers\CountryController;
use KomfortOtdyh\Controllers\StatsController;
use KomfortOtdyh\Controllers\TourController;
use KomfortOtdyh\Database;
use KomfortOtdyh\Response;

$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = '/' . trim($uriPath, '/');
if ($path === '//') {
    $path = '/';
}
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

// Отдача спецификации OpenAPI и коллекции Postman из корня проекта
if ($method === 'GET' && ($path === '/openapi.yaml' || $path === '/postman_collection.json')) {
    $rootFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . ltrim($path, '/');
    if (is_file($rootFile)) {
        Response::sendCorsHeaders();
        $contentType = str_ends_with($path, '.yaml')
            ? 'application/yaml; charset=utf-8'
            : 'application/json; charset=utf-8';
        header('Content-Type: ' . $contentType);
        header('Content-Disposition: inline; filename="' . basename($rootFile) . '"');
        readfile($rootFile);
        exit;
    }
}

// Статические файлы из public/ для встроенного сервера PHP
if ($path !== '/' && !str_starts_with($path, '/api')) {
    $publicDir = realpath(__DIR__);
    $candidate = realpath(__DIR__ . $uriPath);
    if ($publicDir !== false && $candidate !== false && str_starts_with($candidate, $publicDir) && is_file($candidate)) {
        return false;
    }
}

// Маршрутизация REST API
if ($path === '/api' || str_starts_with($path, '/api/')) {
    // Глобальный обработчик исключений в формате JSON
    set_exception_handler(static function (\Throwable $e): never {
        error_log('[КомфортОтдых API] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
        Response::error(
            'INTERNAL_ERROR',
            'Внутренняя ошибка сервера. Проверьте логи приложения.',
            500,
            ['hint' => $e->getMessage()]
        );
    });

    if ($method === 'OPTIONS') {
        Response::noContent();
    }

    $pdo = Database::getConnection();
    $query = $_GET;

    // GET /api/health
    if ($path === '/api/health') {
        if ($method !== 'GET') {
            Response::error('METHOD_NOT_ALLOWED', "Метод {$method} не поддерживается для /api/health.", 405);
        }
        (new StatsController($pdo))->health();
    }

    // GET /api/stats
    if ($path === '/api/stats') {
        if ($method !== 'GET') {
            Response::error('METHOD_NOT_ALLOWED', "Метод {$method} не поддерживается для /api/stats.", 405);
        }
        (new StatsController($pdo))->stats();
    }

    // GET /api (индекс доступных маршрутов)
    if ($path === '/api') {
        Response::json([
            'name' => 'КомфортОтдых REST API',
            'version' => '1.0.0',
            'docs' => '/openapi.yaml',
            'postman' => '/postman_collection.json',
            'endpoints' => [
                'GET /api/health',
                'GET /api/stats',
                'GET|POST /api/countries',
                'GET|PUT|PATCH|DELETE /api/countries/{id}',
                'GET|POST /api/clients',
                'GET|PUT|PATCH|DELETE /api/clients/{id}',
                'GET|POST /api/tours',
                'GET|PUT|PATCH|DELETE /api/tours/{id}',
                'GET|POST /api/bookings',
                'GET|PUT|PATCH|DELETE /api/bookings/{id}',
            ],
        ]);
    }

    // Универсальный диспетчер CRUD-ресурсов
    if (preg_match('#^/api/(countries|clients|tours|bookings)(?:/([^/]+))?$#', $path, $matches)) {
        $resource = $matches[1];
        $rawId = $matches[2] ?? null;

        $controller = match ($resource) {
            'countries' => new CountryController($pdo),
            'clients' => new ClientController($pdo),
            'tours' => new TourController($pdo),
            'bookings' => new BookingController($pdo),
        };

        if ($rawId === null) {
            match ($method) {
                'GET' => $controller->index($query),
                'POST' => $controller->store(),
                default => Response::error('METHOD_NOT_ALLOWED', "Метод {$method} не поддерживается для /api/{$resource}.", 405),
            };
        }

        if (!ctype_digit($rawId) || (int) $rawId <= 0) {
            Response::error('BAD_REQUEST', "Идентификатор ресурса '{$rawId}' должен быть положительным целым числом.", 400);
        }

        $id = (int) $rawId;
        match ($method) {
            'GET' => $controller->show($id),
            'PUT' => $controller->update($id, false),
            'PATCH' => $controller->update($id, true),
            'DELETE' => $controller->destroy($id),
            default => Response::error('METHOD_NOT_ALLOWED', "Метод {$method} не поддерживается для /api/{$resource}/{$id}.", 405),
        };
    }

    Response::error('NOT_FOUND', "Маршрут {$method} {$path} не найден.", 404);
}

// SPA fallback — главная страница админ-панели
$indexFile = __DIR__ . DIRECTORY_SEPARATOR . 'index.html';
if (is_file($indexFile)) {
    header('Content-Type: text/html; charset=utf-8');
    readfile($indexFile);
    exit;
}

http_response_code(404);
echo 'index.html not found';
