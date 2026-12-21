<?php
declare(strict_types=1);

namespace KomfortOtdyh;

// Формирование JSON-ответов API и заголовков CORS
final class Response
{
    public static function sendCorsHeaders(): void
    {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Accept');
        header('Access-Control-Max-Age: 86400');
    }

    public static function json(mixed $data, int $status = 200, ?array $meta = null): never
    {
        self::sendCorsHeaders();
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');

        $payload = ['data' => $data];
        if ($meta !== null) {
            $payload['meta'] = $meta;
        }

        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        exit;
    }

    public static function error(string $code, string $message, int $status = 400, ?array $details = null): never
    {
        self::sendCorsHeaders();
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');

        $error = [
            'code' => $code,
            'message' => $message,
        ];
        if ($details !== null && $details !== []) {
            $error['details'] = $details;
        }

        echo json_encode(['error' => $error], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        exit;
    }

    public static function noContent(): never
    {
        self::sendCorsHeaders();
        http_response_code(204);
        exit;
    }

    // Чтение и проверка JSON-тела запроса
    public static function getJsonBody(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            self::error('INVALID_JSON', 'Тело запроса не может быть пустым. Ожидается JSON-объект.', 400);
        }

        $decoded = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded) || array_is_list($decoded)) {
            self::error('INVALID_JSON', 'Некорректный JSON в теле запроса. Ожидается JSON-объект.', 400, [
                'json_error' => json_last_error_msg(),
            ]);
        }

        return $decoded;
    }
}
