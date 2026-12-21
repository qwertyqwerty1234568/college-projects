<?php
declare(strict_types=1);

namespace KomfortOtdyh;

use DateTimeImmutable;

// Валидация входных данных со сбором ошибок по полям
final class Validator
{
    private array $errors = [];

    public function addError(string $field, string $message): void
    {
        $this->errors[$field][] = $message;
    }

    public function hasErrors(): bool
    {
        return $this->errors !== [];
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function requiredString(array $input, string $field, string $label, int $minLen = 1, int $maxLen = 255, bool $isPatch = false): ?string
    {
        if (!array_key_exists($field, $input)) {
            if (!$isPatch) {
                $this->addError($field, "Поле «{$label}» обязательно для заполнения.");
            }
            return null;
        }

        if (!is_string($input[$field])) {
            $this->addError($field, "Поле «{$label}» должно быть строкой.");
            return null;
        }

        $value = trim($input[$field]);
        $len = mb_strlen($value, 'UTF-8');

        if ($len === 0) {
            $this->addError($field, "Поле «{$label}» не может быть пустым.");
            return null;
        }
        if ($len < $minLen) {
            $this->addError($field, "Поле «{$label}» должно содержать минимум {$minLen} симв.");
        }
        if ($len > $maxLen) {
            $this->addError($field, "Поле «{$label}» должно содержать не более {$maxLen} симв.");
        }

        return $value;
    }

    public function optionalString(array $input, string $field, string $label, int $maxLen = 2000): ?string
    {
        if (!array_key_exists($field, $input) || $input[$field] === null) {
            return null;
        }

        if (!is_string($input[$field])) {
            $this->addError($field, "Поле «{$label}» должно быть строкой или null.");
            return null;
        }

        $value = trim($input[$field]);
        if ($value === '') {
            return null;
        }

        if (mb_strlen($value, 'UTF-8') > $maxLen) {
            $this->addError($field, "Поле «{$label}» должно содержать не более {$maxLen} симв.");
        }

        return $value;
    }

    public function email(array $input, string $field, bool $isPatch = false): ?string
    {
        $value = $this->requiredString($input, $field, 'Email', 5, 160, $isPatch);
        if ($value !== null && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            $this->addError($field, 'Некорректный формат электронной почты.');
        }
        return $value !== null ? mb_strtolower($value, 'UTF-8') : null;
    }

    public function isoCode2(array $input, string $field, bool $isPatch = false): ?string
    {
        $value = $this->requiredString($input, $field, 'Код страны (ISO)', 2, 2, $isPatch);
        if ($value !== null) {
            $upper = strtoupper($value);
            if (!preg_match('/^[A-Z]{2}$/', $upper)) {
                $this->addError($field, 'Код страны должен состоять ровно из 2 латинских букв (например, ES, VN, NO).');
            }
            return $upper;
        }
        return null;
    }

    public function currency(array $input, string $field, bool $isPatch = false): ?string
    {
        $value = $this->requiredString($input, $field, 'Валюта', 3, 5, $isPatch);
        if ($value !== null) {
            $upper = strtoupper($value);
            if (!preg_match('/^[A-Z]{3,5}$/', $upper)) {
                $this->addError($field, 'Код валюты должен содержать от 3 до 5 латинских букв (например, EUR, VND, NOK).');
            }
            return $upper;
        }
        return null;
    }

    public function phone(array $input, string $field, bool $isPatch = false): ?string
    {
        $value = $this->requiredString($input, $field, 'Телефон', 6, 40, $isPatch);
        if ($value !== null && !preg_match('/^[+0-9()\-\s]{6,40}$/', $value)) {
            $this->addError($field, 'Телефон содержит недопустимые символы.');
        }
        return $value;
    }

    public function date(array $input, string $field, string $label, bool $required = true, bool $isPatch = false): ?string
    {
        if (!array_key_exists($field, $input) || $input[$field] === null || $input[$field] === '') {
            if ($required && !$isPatch) {
                $this->addError($field, "Поле «{$label}» обязательно (формат YYYY-MM-DD).");
            }
            return null;
        }

        if (!is_string($input[$field])) {
            $this->addError($field, "Поле «{$label}» должно быть строкой в формате YYYY-MM-DD.");
            return null;
        }

        $value = trim($input[$field]);
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if (!$dt || $dt->format('Y-m-d') !== $value) {
            $this->addError($field, "Поле «{$label}» должно быть корректной датой в формате YYYY-MM-DD.");
            return null;
        }

        return $value;
    }

    public function intRange(array $input, string $field, string $label, int $min, int $max, bool $required = true, bool $isPatch = false): ?int
    {
        if (!array_key_exists($field, $input) || $input[$field] === null || $input[$field] === '') {
            if ($required && !$isPatch) {
                $this->addError($field, "Поле «{$label}» обязательно.");
            }
            return null;
        }

        if (filter_var($input[$field], FILTER_VALIDATE_INT) === false) {
            $this->addError($field, "Поле «{$label}» должно быть целым числом.");
            return null;
        }

        $val = (int) $input[$field];
        if ($val < $min || $val > $max) {
            $this->addError($field, "Поле «{$label}» должно быть в диапазоне от {$min} до {$max}.");
        }

        return $val;
    }

    public function floatPositive(array $input, string $field, string $label, bool $isPatch = false): ?float
    {
        if (!array_key_exists($field, $input) || $input[$field] === null || $input[$field] === '') {
            if (!$isPatch) {
                $this->addError($field, "Поле «{$label}» обязательно.");
            }
            return null;
        }

        if (!is_numeric($input[$field])) {
            $this->addError($field, "Поле «{$label}» должно быть числом.");
            return null;
        }

        $val = round((float) $input[$field], 2);
        if ($val <= 0) {
            $this->addError($field, "Поле «{$label}» должно быть больше 0.");
        }

        return $val;
    }

    public function booleanInt(array $input, string $field, string $label, int $default = 0, bool $isPatch = false): ?int
    {
        if (!array_key_exists($field, $input)) {
            return $isPatch ? null : $default;
        }

        $raw = $input[$field];
        if (is_bool($raw)) {
            return $raw ? 1 : 0;
        }
        if ($raw === 0 || $raw === 1 || $raw === '0' || $raw === '1') {
            return (int) $raw;
        }
        if (is_string($raw)) {
            $lower = strtolower(trim($raw));
            if ($lower === 'true') {
                return 1;
            }
            if ($lower === 'false') {
                return 0;
            }
        }

        $this->addError($field, "Поле «{$label}» должно быть логическим значением (true/false или 0/1).");
        return null;
    }

    public function enum(array $input, string $field, string $label, array $allowed, ?string $default = null, bool $isPatch = false): ?string
    {
        if (!array_key_exists($field, $input) || $input[$field] === null || $input[$field] === '') {
            return $isPatch ? null : $default;
        }

        if (!is_string($input[$field]) || !in_array($input[$field], $allowed, true)) {
            $this->addError($field, "Поле «{$label}» должно принимать одно из значений: " . implode(', ', $allowed) . '.');
            return null;
        }

        return $input[$field];
    }

    // Разбор параметров пагинации page/limit
    public static function pagination(array $query, int $defaultLimit = 20, int $maxLimit = 100): array
    {
        $page = isset($query['page']) && is_numeric($query['page']) ? max(1, (int) $query['page']) : 1;
        $limit = isset($query['limit']) && is_numeric($query['limit']) ? (int) $query['limit'] : $defaultLimit;
        $limit = max(1, min($maxLimit, $limit));

        return [
            'page' => $page,
            'limit' => $limit,
            'offset' => ($page - 1) * $limit,
        ];
    }
}
