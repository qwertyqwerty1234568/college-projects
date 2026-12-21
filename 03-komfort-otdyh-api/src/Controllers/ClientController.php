<?php
declare(strict_types=1);

namespace KomfortOtdyh\Controllers;

use KomfortOtdyh\Response;
use KomfortOtdyh\Validator;
use PDO;
use PDOException;

final class ClientController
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
            $where[] = '(lower_utf8(cl.full_name) LIKE lower_utf8(:q) OR lower_utf8(cl.email) LIKE lower_utf8(:q) OR lower_utf8(cl.phone) LIKE lower_utf8(:q) OR lower_utf8(cl.passport_number) LIKE lower_utf8(:q) OR lower_utf8(COALESCE(cl.city, \'\')) LIKE lower_utf8(:q))';
            $params[':q'] = $q;
        }

        if (!empty($query['city']) && is_string($query['city'])) {
            $where[] = 'lower_utf8(COALESCE(cl.city, \'\')) = lower_utf8(:city)';
            $params[':city'] = trim($query['city']);
        }

        $whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

        $allowedSorts = [
            'id' => 'cl.id',
            'full_name' => 'cl.full_name',
            'city' => 'cl.city',
            'created_at' => 'cl.created_at',
            'bookings_count' => 'bookings_count',
        ];
        $sortParam = is_string($query['sort'] ?? null) ? trim($query['sort']) : '-created_at';
        $direction = 'ASC';
        if (str_starts_with($sortParam, '-')) {
            $direction = 'DESC';
            $sortParam = substr($sortParam, 1);
        }
        $orderBy = $allowedSorts[$sortParam] ?? 'cl.created_at';

        $pg = Validator::pagination($query, 20, 100);

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM clients cl {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql = "SELECT
                    cl.*,
                    COUNT(b.id) AS bookings_count,
                    COALESCE(SUM(CASE WHEN b.status IN ('confirmed', 'paid') THEN b.total_price ELSE 0 END), 0) AS total_spent
                FROM clients cl
                LEFT JOIN bookings b ON b.client_id = cl.id
                {$whereSql}
                GROUP BY cl.id
                ORDER BY {$orderBy} {$direction}, cl.id DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $pg['limit'], PDO::PARAM_INT);
        $stmt->bindValue(':offset', $pg['offset'], PDO::PARAM_INT);
        $stmt->execute();

        $items = array_map([$this, 'formatClient'], $stmt->fetchAll());

        Response::json($items, 200, [
            'page' => $pg['page'],
            'limit' => $pg['limit'],
            'total' => $total,
            'pages' => (int) max(1, ceil($total / $pg['limit'])),
        ]);
    }

    public function show(int $id): never
    {
        $row = $this->fetchById($id);
        if (!$row) {
            Response::error('NOT_FOUND', "Клиент с ID {$id} не найден.", 404);
        }

        $bookingsStmt = $this->pdo->prepare(
            "SELECT
                b.id,
                b.tour_id,
                b.persons_count,
                b.total_price,
                b.status,
                b.notes,
                b.booked_at,
                t.title AS tour_title,
                t.start_date AS tour_start_date,
                t.end_date AS tour_end_date,
                c.name AS country_name,
                c.code AS country_code
             FROM bookings b
             JOIN tours t ON t.id = b.tour_id
             JOIN countries c ON c.id = t.country_id
             WHERE b.client_id = :id
             ORDER BY b.booked_at DESC, b.id DESC"
        );
        $bookingsStmt->execute([':id' => $id]);
        $bookings = $bookingsStmt->fetchAll();

        foreach ($bookings as &$b) {
            $b['id'] = (int) $b['id'];
            $b['tour_id'] = (int) $b['tour_id'];
            $b['persons_count'] = (int) $b['persons_count'];
            $b['total_price'] = round((float) $b['total_price'], 2);
        }
        unset($b);

        $client = $this->formatClient($row);
        $client['bookings'] = $bookings;

        Response::json($client);
    }

    public function store(): never
    {
        $input = Response::getJsonBody();
        $v = new Validator();

        $fullName = $v->requiredString($input, 'full_name', 'ФИО', 3, 180);
        $email = $v->email($input, 'email');
        $phone = $v->phone($input, 'phone');
        $passportNumber = $v->requiredString($input, 'passport_number', 'Номер паспорта', 5, 40);
        $birthDate = $v->date($input, 'birth_date', 'Дата рождения', false);
        $city = $v->optionalString($input, 'city', 'Город', 100);
        $notes = $v->optionalString($input, 'notes', 'Примечания', 2000);

        if ($v->hasErrors()) {
            Response::error('VALIDATION_ERROR', 'Ошибка валидации данных клиента.', 422, ['fields' => $v->errors()]);
        }

        try {
            $now = gmdate('Y-m-d H:i:s');
            $stmt = $this->pdo->prepare(
                'INSERT INTO clients (full_name, email, phone, passport_number, birth_date, city, notes, created_at, updated_at)
                 VALUES (:full_name, :email, :phone, :passport_number, :birth_date, :city, :notes, :created_at, :updated_at)'
            );
            $stmt->execute([
                ':full_name' => $fullName,
                ':email' => $email,
                ':phone' => $phone,
                ':passport_number' => $passportNumber,
                ':birth_date' => $birthDate,
                ':city' => $city,
                ':notes' => $notes,
                ':created_at' => $now,
                ':updated_at' => $now,
            ]);
        } catch (PDOException $e) {
            if ($this->isUniqueViolation($e)) {
                Response::error('CONFLICT', 'Клиент с таким email или номером паспорта уже зарегистрирован.', 409);
            }
            throw $e;
        }

        $newId = (int) $this->pdo->lastInsertId();
        Response::json($this->formatClient($this->fetchById($newId)), 201);
    }

    public function update(int $id, bool $isPatch): never
    {
        $existing = $this->fetchById($id);
        if (!$existing) {
            Response::error('NOT_FOUND', "Клиент с ID {$id} не найден.", 404);
        }

        $input = Response::getJsonBody();
        $v = new Validator();
        $fields = [];
        $params = [':id' => $id];

        if (!$isPatch || array_key_exists('full_name', $input)) {
            $fields[] = 'full_name = :full_name';
            $params[':full_name'] = $v->requiredString($input, 'full_name', 'ФИО', 3, 180, false);
        }
        if (!$isPatch || array_key_exists('email', $input)) {
            $fields[] = 'email = :email';
            $params[':email'] = $v->email($input, 'email', false);
        }
        if (!$isPatch || array_key_exists('phone', $input)) {
            $fields[] = 'phone = :phone';
            $params[':phone'] = $v->phone($input, 'phone', false);
        }
        if (!$isPatch || array_key_exists('passport_number', $input)) {
            $fields[] = 'passport_number = :passport_number';
            $params[':passport_number'] = $v->requiredString($input, 'passport_number', 'Номер паспорта', 5, 40, false);
        }
        if (!$isPatch || array_key_exists('birth_date', $input)) {
            $fields[] = 'birth_date = :birth_date';
            $params[':birth_date'] = $v->date($input, 'birth_date', 'Дата рождения', false, false);
        }
        if (!$isPatch || array_key_exists('city', $input)) {
            $fields[] = 'city = :city';
            $params[':city'] = $v->optionalString($input, 'city', 'Город', 100);
        }
        if (!$isPatch || array_key_exists('notes', $input)) {
            $fields[] = 'notes = :notes';
            $params[':notes'] = $v->optionalString($input, 'notes', 'Примечания', 2000);
        }

        if ($v->hasErrors()) {
            Response::error('VALIDATION_ERROR', 'Ошибка валидации данных клиента.', 422, ['fields' => $v->errors()]);
        }

        if ($fields === []) {
            Response::json($this->formatClient($existing));
        }

        $fields[] = 'updated_at = :updated_at';
        $params[':updated_at'] = gmdate('Y-m-d H:i:s');

        try {
            $sql = 'UPDATE clients SET ' . implode(', ', $fields) . ' WHERE id = :id';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
        } catch (PDOException $e) {
            if ($this->isUniqueViolation($e)) {
                Response::error('CONFLICT', 'Клиент с таким email или номером паспорта уже зарегистрирован.', 409);
            }
            throw $e;
        }

        Response::json($this->formatClient($this->fetchById($id)));
    }

    public function destroy(int $id): never
    {
        $existing = $this->fetchById($id);
        if (!$existing) {
            Response::error('NOT_FOUND', "Клиент с ID {$id} не найден.", 404);
        }

        // При удалении клиента каскадно удаляются его бронирования; вернём свободные места по активным броням.
        $this->pdo->beginTransaction();
        try {
            $activeBookingsStmt = $this->pdo->prepare(
                "SELECT tour_id, persons_count FROM bookings WHERE client_id = :id AND status != 'cancelled'"
            );
            $activeBookingsStmt->execute([':id' => $id]);
            foreach ($activeBookingsStmt->fetchAll() as $b) {
                $this->pdo->prepare(
                    "UPDATE tours
                     SET available_spots = MIN(max_participants, available_spots + :persons),
                         status = CASE WHEN status = 'sold_out' THEN 'active' ELSE status END,
                         updated_at = :now
                     WHERE id = :tour_id"
                )->execute([
                    ':persons' => (int) $b['persons_count'],
                    ':now' => gmdate('Y-m-d H:i:s'),
                    ':tour_id' => (int) $b['tour_id'],
                ]);
            }

            $this->pdo->prepare('DELETE FROM clients WHERE id = :id')->execute([':id' => $id]);
            $this->pdo->commit();
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        Response::noContent();
    }

    private function fetchById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT
                cl.*,
                COUNT(b.id) AS bookings_count,
                COALESCE(SUM(CASE WHEN b.status IN ('confirmed', 'paid') THEN b.total_price ELSE 0 END), 0) AS total_spent
             FROM clients cl
             LEFT JOIN bookings b ON b.client_id = cl.id
             WHERE cl.id = :id
             GROUP BY cl.id"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    private function formatClient(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'full_name' => $row['full_name'],
            'email' => $row['email'],
            'phone' => $row['phone'],
            'passport_number' => $row['passport_number'],
            'birth_date' => $row['birth_date'],
            'city' => $row['city'],
            'notes' => $row['notes'],
            'bookings_count' => isset($row['bookings_count']) ? (int) $row['bookings_count'] : 0,
            'total_spent' => isset($row['total_spent']) ? round((float) $row['total_spent'], 2) : 0.0,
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
