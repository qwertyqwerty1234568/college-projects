<?php
declare(strict_types=1);

namespace KomfortOtdyh\Controllers;

use KomfortOtdyh\Response;
use KomfortOtdyh\Validator;
use PDO;
use PDOException;

final class CountryController
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function index(array $query): never
    {
        $where = [];
        $params = [];

        if (!empty($query['q']) && is_string($query['q'])) {
            $q = '%' . trim($query['q']) . '%';
            $where[] = '(lower_utf8(c.name) LIKE lower_utf8(:q) OR lower_utf8(c.code) LIKE lower_utf8(:q) OR lower_utf8(COALESCE(c.capital, \'\')) LIKE lower_utf8(:q) OR lower_utf8(c.continent) LIKE lower_utf8(:q))';
            $params[':q'] = $q;
        }

        if (isset($query['visa_required']) && $query['visa_required'] !== '') {
            $raw = strtolower((string) $query['visa_required']);
            if ($raw === '1' || $raw === 'true') {
                $where[] = 'c.visa_required = 1';
            } elseif ($raw === '0' || $raw === 'false') {
                $where[] = 'c.visa_required = 0';
            }
        }

        if (!empty($query['continent']) && is_string($query['continent'])) {
            $where[] = 'lower_utf8(c.continent) = lower_utf8(:continent)';
            $params[':continent'] = trim($query['continent']);
        }

        $whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

        $allowedSorts = [
            'id' => 'c.id',
            'name' => 'c.name',
            'code' => 'c.code',
            'continent' => 'c.continent',
            'tours_count' => 'tours_count',
            'created_at' => 'c.created_at',
        ];
        $sortParam = is_string($query['sort'] ?? null) ? trim($query['sort']) : 'name';
        $direction = 'ASC';
        if (str_starts_with($sortParam, '-')) {
            $direction = 'DESC';
            $sortParam = substr($sortParam, 1);
        }
        $orderBy = $allowedSorts[$sortParam] ?? 'c.name';
        if (isset($query['order']) && strtolower((string) $query['order']) === 'desc') {
            $direction = 'DESC';
        } elseif (isset($query['order']) && strtolower((string) $query['order']) === 'asc') {
            $direction = 'ASC';
        }

        $pg = Validator::pagination($query, 20, 100);

        $countSql = "SELECT COUNT(*) FROM countries c {$whereSql}";
        $countStmt = $this->pdo->prepare($countSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql = "SELECT
                    c.*,
                    COUNT(t.id) AS tours_count
                FROM countries c
                LEFT JOIN tours t ON t.country_id = c.id
                {$whereSql}
                GROUP BY c.id
                ORDER BY {$orderBy} {$direction}, c.id ASC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $pg['limit'], PDO::PARAM_INT);
        $stmt->bindValue(':offset', $pg['offset'], PDO::PARAM_INT);
        $stmt->execute();

        $items = array_map([$this, 'formatCountry'], $stmt->fetchAll());

        Response::json($items, 200, [
            'page' => $pg['page'],
            'limit' => $pg['limit'],
            'total' => $total,
            'pages' => (int) max(1, ceil($total / $pg['limit'])),
        ]);
    }

    public function show(int $id): never
    {
        $stmt = $this->pdo->prepare('SELECT * FROM countries WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        if (!$row) {
            Response::error('NOT_FOUND', "Страна с ID {$id} не найдена.", 404);
        }

        $toursStmt = $this->pdo->prepare(
            'SELECT id, title, price, duration_days, start_date, end_date, hotel_name, hotel_rating, max_participants, available_spots, status
             FROM tours
             WHERE country_id = :id
             ORDER BY start_date ASC, id ASC'
        );
        $toursStmt->execute([':id' => $id]);
        $tours = $toursStmt->fetchAll();

        foreach ($tours as &$tour) {
            $tour['id'] = (int) $tour['id'];
            $tour['price'] = round((float) $tour['price'], 2);
            $tour['duration_days'] = (int) $tour['duration_days'];
            $tour['hotel_rating'] = $tour['hotel_rating'] !== null ? (int) $tour['hotel_rating'] : null;
            $tour['max_participants'] = (int) $tour['max_participants'];
            $tour['available_spots'] = (int) $tour['available_spots'];
        }
        unset($tour);

        $country = $this->formatCountry($row);
        $country['tours_count'] = count($tours);
        $country['tours'] = $tours;

        Response::json($country);
    }

    public function store(): never
    {
        $input = Response::getJsonBody();
        $v = new Validator();

        $name = $v->requiredString($input, 'name', 'Название страны', 2, 120);
        $code = $v->isoCode2($input, 'code');
        $continent = $v->requiredString($input, 'continent', 'Континент', 2, 60);
        $visaRequired = $v->booleanInt($input, 'visa_required', 'Виза', 0);
        $currency = $v->currency($input, 'currency');
        $capital = $v->optionalString($input, 'capital', 'Столица', 120);
        $description = $v->optionalString($input, 'description', 'Описание', 2000);

        if ($v->hasErrors()) {
            Response::error('VALIDATION_ERROR', 'Ошибка валидации данных страны.', 422, ['fields' => $v->errors()]);
        }

        try {
            $now = gmdate('Y-m-d H:i:s');
            $stmt = $this->pdo->prepare(
                'INSERT INTO countries (name, code, continent, visa_required, currency, capital, description, created_at, updated_at)
                 VALUES (:name, :code, :continent, :visa_required, :currency, :capital, :description, :created_at, :updated_at)'
            );
            $stmt->execute([
                ':name' => $name,
                ':code' => $code,
                ':continent' => $continent,
                ':visa_required' => $visaRequired,
                ':currency' => $currency,
                ':capital' => $capital,
                ':description' => $description,
                ':created_at' => $now,
                ':updated_at' => $now,
            ]);
        } catch (PDOException $e) {
            if ($this->isUniqueViolation($e)) {
                Response::error('CONFLICT', 'Страна с таким названием или ISO-кодом уже существует.', 409);
            }
            throw $e;
        }

        $newId = (int) $this->pdo->lastInsertId();
        $row = $this->fetchById($newId);

        Response::json($this->formatCountry($row), 201);
    }

    public function update(int $id, bool $isPatch): never
    {
        $existing = $this->fetchById($id);
        if (!$existing) {
            Response::error('NOT_FOUND', "Страна с ID {$id} не найдена.", 404);
        }

        $input = Response::getJsonBody();
        $v = new Validator();

        $fields = [];
        $params = [':id' => $id];

        if (!$isPatch || array_key_exists('name', $input)) {
            $name = $v->requiredString($input, 'name', 'Название страны', 2, 120, false);
            $fields[] = 'name = :name';
            $params[':name'] = $name;
        }
        if (!$isPatch || array_key_exists('code', $input)) {
            $code = $v->isoCode2($input, 'code', false);
            $fields[] = 'code = :code';
            $params[':code'] = $code;
        }
        if (!$isPatch || array_key_exists('continent', $input)) {
            $continent = $v->requiredString($input, 'continent', 'Континент', 2, 60, false);
            $fields[] = 'continent = :continent';
            $params[':continent'] = $continent;
        }
        if (!$isPatch || array_key_exists('visa_required', $input)) {
            $visa = $v->booleanInt($input, 'visa_required', 'Виза', 0, false);
            $fields[] = 'visa_required = :visa_required';
            $params[':visa_required'] = $visa;
        }
        if (!$isPatch || array_key_exists('currency', $input)) {
            $currency = $v->currency($input, 'currency', false);
            $fields[] = 'currency = :currency';
            $params[':currency'] = $currency;
        }
        if (!$isPatch || array_key_exists('capital', $input)) {
            $capital = $v->optionalString($input, 'capital', 'Столица', 120);
            $fields[] = 'capital = :capital';
            $params[':capital'] = $capital;
        }
        if (!$isPatch || array_key_exists('description', $input)) {
            $description = $v->optionalString($input, 'description', 'Описание', 2000);
            $fields[] = 'description = :description';
            $params[':description'] = $description;
        }

        if ($v->hasErrors()) {
            Response::error('VALIDATION_ERROR', 'Ошибка валидации данных страны.', 422, ['fields' => $v->errors()]);
        }

        if ($fields === []) {
            Response::json($this->formatCountry($existing));
        }

        $fields[] = 'updated_at = :updated_at';
        $params[':updated_at'] = gmdate('Y-m-d H:i:s');

        try {
            $sql = 'UPDATE countries SET ' . implode(', ', $fields) . ' WHERE id = :id';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
        } catch (PDOException $e) {
            if ($this->isUniqueViolation($e)) {
                Response::error('CONFLICT', 'Страна с таким названием или ISO-кодом уже существует.', 409);
            }
            throw $e;
        }

        $updated = $this->fetchById($id);
        Response::json($this->formatCountry($updated));
    }

    public function destroy(int $id): never
    {
        $existing = $this->fetchById($id);
        if (!$existing) {
            Response::error('NOT_FOUND', "Страна с ID {$id} не найдена.", 404);
        }

        $tourCountStmt = $this->pdo->prepare('SELECT COUNT(*) FROM tours WHERE country_id = :id');
        $tourCountStmt->execute([':id' => $id]);
        $tourCount = (int) $tourCountStmt->fetchColumn();

        if ($tourCount > 0) {
            Response::error(
                'CONFLICT',
                "Нельзя удалить страну «{$existing['name']}»: к ней привязаны туры ({$tourCount} шт.). Сначала удалите или перенесите туры.",
                409,
                ['tours_count' => $tourCount]
            );
        }

        $stmt = $this->pdo->prepare('DELETE FROM countries WHERE id = :id');
        $stmt->execute([':id' => $id]);

        Response::noContent();
    }

    private function fetchById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT c.*, (SELECT COUNT(*) FROM tours t WHERE t.country_id = c.id) AS tours_count
             FROM countries c
             WHERE c.id = :id'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    private function formatCountry(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'name' => $row['name'],
            'code' => $row['code'],
            'continent' => $row['continent'],
            'visa_required' => (bool) $row['visa_required'],
            'currency' => $row['currency'],
            'capital' => $row['capital'],
            'description' => $row['description'],
            'tours_count' => isset($row['tours_count']) ? (int) $row['tours_count'] : 0,
            'created_at' => $row['created_at'],
            'updated_at' => $row['updated_at'],
        ];
    }

    // Проверка ошибки нарушения уникальности SQLite
    private function isUniqueViolation(PDOException $e): bool
    {
        return str_contains($e->getMessage(), 'UNIQUE constraint failed');
    }
}
