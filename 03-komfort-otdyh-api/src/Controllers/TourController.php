<?php
declare(strict_types=1);

namespace KomfortOtdyh\Controllers;

use KomfortOtdyh\Response;
use KomfortOtdyh\Validator;
use PDO;

final class TourController
{
    private const STATUSES = ['active', 'draft', 'sold_out', 'archived'];

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function index(array $query): never
    {
        $where = [];
        $params = [];

        if (!empty($query['q']) && is_string($query['q'])) {
            $q = '%' . trim($query['q']) . '%';
            $where[] = '(lower_utf8(t.title) LIKE lower_utf8(:q) OR lower_utf8(COALESCE(t.description, \'\')) LIKE lower_utf8(:q) OR lower_utf8(COALESCE(t.hotel_name, \'\')) LIKE lower_utf8(:q) OR lower_utf8(c.name) LIKE lower_utf8(:q))';
            $params[':q'] = $q;
        }

        if (isset($query['country_id']) && $query['country_id'] !== '' && is_numeric($query['country_id'])) {
            $where[] = 't.country_id = :country_id';
            $params[':country_id'] = (int) $query['country_id'];
        }

        if (!empty($query['status']) && is_string($query['status']) && in_array($query['status'], self::STATUSES, true)) {
            $where[] = 't.status = :status';
            $params[':status'] = $query['status'];
        }

        if (isset($query['min_price']) && $query['min_price'] !== '' && is_numeric($query['min_price'])) {
            $where[] = 't.price >= :min_price';
            $params[':min_price'] = (float) $query['min_price'];
        }

        if (isset($query['max_price']) && $query['max_price'] !== '' && is_numeric($query['max_price'])) {
            $where[] = 't.price <= :max_price';
            $params[':max_price'] = (float) $query['max_price'];
        }

        if (isset($query['hotel_rating']) && $query['hotel_rating'] !== '' && is_numeric($query['hotel_rating'])) {
            $where[] = 't.hotel_rating >= :hotel_rating';
            $params[':hotel_rating'] = (int) $query['hotel_rating'];
        }

        if (!empty($query['date_from']) && is_string($query['date_from'])) {
            $where[] = 't.start_date >= :date_from';
            $params[':date_from'] = trim($query['date_from']);
        }

        $whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

        $allowedSorts = [
            'id' => 't.id',
            'title' => 't.title',
            'price' => 't.price',
            'start_date' => 't.start_date',
            'duration_days' => 't.duration_days',
            'available_spots' => 't.available_spots',
            'hotel_rating' => 't.hotel_rating',
            'created_at' => 't.created_at',
        ];
        $sortParam = is_string($query['sort'] ?? null) ? trim($query['sort']) : 'start_date';
        $direction = 'ASC';
        if (str_starts_with($sortParam, '-')) {
            $direction = 'DESC';
            $sortParam = substr($sortParam, 1);
        }
        $orderBy = $allowedSorts[$sortParam] ?? 't.start_date';
        if (isset($query['order']) && strtolower((string) $query['order']) === 'desc') {
            $direction = 'DESC';
        } elseif (isset($query['order']) && strtolower((string) $query['order']) === 'asc') {
            $direction = 'ASC';
        }

        $pg = Validator::pagination($query, 20, 100);

        $countSql = "SELECT COUNT(*) FROM tours t JOIN countries c ON c.id = t.country_id {$whereSql}";
        $countStmt = $this->pdo->prepare($countSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql = "SELECT
                    t.*,
                    c.name AS country_name,
                    c.code AS country_code,
                    c.continent AS country_continent,
                    c.visa_required AS country_visa_required,
                    c.currency AS country_currency,
                    (SELECT COUNT(*) FROM bookings b WHERE b.tour_id = t.id AND b.status != 'cancelled') AS active_bookings_count
                FROM tours t
                JOIN countries c ON c.id = t.country_id
                {$whereSql}
                ORDER BY {$orderBy} {$direction}, t.id ASC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $pg['limit'], PDO::PARAM_INT);
        $stmt->bindValue(':offset', $pg['offset'], PDO::PARAM_INT);
        $stmt->execute();

        $items = array_map([$this, 'formatTour'], $stmt->fetchAll());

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
            Response::error('NOT_FOUND', "Тур с ID {$id} не найден.", 404);
        }

        Response::json($this->formatTour($row));
    }

    public function store(): never
    {
        $input = Response::getJsonBody();
        $v = new Validator();

        $countryId = $v->intRange($input, 'country_id', 'Страна', 1, 999999);
        $title = $v->requiredString($input, 'title', 'Название тура', 3, 200);
        $description = $v->optionalString($input, 'description', 'Описание', 3000);
        $price = $v->floatPositive($input, 'price', 'Цена');
        $durationDays = $v->intRange($input, 'duration_days', 'Длительность (дней)', 1, 365);
        $startDate = $v->date($input, 'start_date', 'Дата начала', true);
        $endDate = $v->date($input, 'end_date', 'Дата окончания', true);
        $hotelName = $v->optionalString($input, 'hotel_name', 'Отель', 160);
        $hotelRating = $v->intRange($input, 'hotel_rating', 'Рейтинг отеля', 1, 5, false);
        $maxParticipants = $v->intRange($input, 'max_participants', 'Макс. участников', 1, 500);
        $availableSpots = array_key_exists('available_spots', $input)
            ? $v->intRange($input, 'available_spots', 'Свободные места', 0, 500, false)
            : $maxParticipants;
        $status = $v->enum($input, 'status', 'Статус', self::STATUSES, 'active');

        if ($startDate !== null && $endDate !== null && $endDate < $startDate) {
            $v->addError('end_date', 'Дата окончания не может быть раньше даты начала.');
        }

        if ($maxParticipants !== null && $availableSpots !== null && $availableSpots > $maxParticipants) {
            $v->addError('available_spots', 'Свободные места не могут превышать максимум участников.');
        }

        if ($countryId !== null && !$this->countryExists($countryId)) {
            $v->addError('country_id', "Страна с ID {$countryId} не найдена.");
        }

        if ($v->hasErrors()) {
            Response::error('VALIDATION_ERROR', 'Ошибка валидации данных тура.', 422, ['fields' => $v->errors()]);
        }

        if ($availableSpots === 0 && $status === 'active') {
            $status = 'sold_out';
        }

        $now = gmdate('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare(
            'INSERT INTO tours (country_id, title, description, price, duration_days, start_date, end_date, hotel_name, hotel_rating, max_participants, available_spots, status, created_at, updated_at)
             VALUES (:country_id, :title, :description, :price, :duration_days, :start_date, :end_date, :hotel_name, :hotel_rating, :max_participants, :available_spots, :status, :created_at, :updated_at)'
        );
        $stmt->execute([
            ':country_id' => $countryId,
            ':title' => $title,
            ':description' => $description,
            ':price' => $price,
            ':duration_days' => $durationDays,
            ':start_date' => $startDate,
            ':end_date' => $endDate,
            ':hotel_name' => $hotelName,
            ':hotel_rating' => $hotelRating,
            ':max_participants' => $maxParticipants,
            ':available_spots' => $availableSpots,
            ':status' => $status,
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);

        $newId = (int) $this->pdo->lastInsertId();
        Response::json($this->formatTour($this->fetchById($newId)), 201);
    }

    public function update(int $id, bool $isPatch): never
    {
        $existing = $this->fetchById($id);
        if (!$existing) {
            Response::error('NOT_FOUND', "Тур с ID {$id} не найден.", 404);
        }

        $input = Response::getJsonBody();
        $v = new Validator();
        $fields = [];
        $params = [':id' => $id];

        $finalStartDate = (string) $existing['start_date'];
        $finalEndDate = (string) $existing['end_date'];
        $finalMax = (int) $existing['max_participants'];
        $finalAvailable = (int) $existing['available_spots'];

        if (!$isPatch || array_key_exists('country_id', $input)) {
            $countryId = $v->intRange($input, 'country_id', 'Страна', 1, 999999, true, false);
            if ($countryId !== null && !$this->countryExists($countryId)) {
                $v->addError('country_id', "Страна с ID {$countryId} не найдена.");
            }
            $fields[] = 'country_id = :country_id';
            $params[':country_id'] = $countryId;
        }
        if (!$isPatch || array_key_exists('title', $input)) {
            $fields[] = 'title = :title';
            $params[':title'] = $v->requiredString($input, 'title', 'Название тура', 3, 200, false);
        }
        if (!$isPatch || array_key_exists('description', $input)) {
            $fields[] = 'description = :description';
            $params[':description'] = $v->optionalString($input, 'description', 'Описание', 3000);
        }
        if (!$isPatch || array_key_exists('price', $input)) {
            $fields[] = 'price = :price';
            $params[':price'] = $v->floatPositive($input, 'price', 'Цена', false);
        }
        if (!$isPatch || array_key_exists('duration_days', $input)) {
            $fields[] = 'duration_days = :duration_days';
            $params[':duration_days'] = $v->intRange($input, 'duration_days', 'Длительность (дней)', 1, 365, true, false);
        }
        if (!$isPatch || array_key_exists('start_date', $input)) {
            $sd = $v->date($input, 'start_date', 'Дата начала', true, false);
            if ($sd !== null) {
                $finalStartDate = $sd;
            }
            $fields[] = 'start_date = :start_date';
            $params[':start_date'] = $sd;
        }
        if (!$isPatch || array_key_exists('end_date', $input)) {
            $ed = $v->date($input, 'end_date', 'Дата окончания', true, false);
            if ($ed !== null) {
                $finalEndDate = $ed;
            }
            $fields[] = 'end_date = :end_date';
            $params[':end_date'] = $ed;
        }
        if (!$isPatch || array_key_exists('hotel_name', $input)) {
            $fields[] = 'hotel_name = :hotel_name';
            $params[':hotel_name'] = $v->optionalString($input, 'hotel_name', 'Отель', 160);
        }
        if (!$isPatch || array_key_exists('hotel_rating', $input)) {
            $fields[] = 'hotel_rating = :hotel_rating';
            $params[':hotel_rating'] = $v->intRange($input, 'hotel_rating', 'Рейтинг отеля', 1, 5, false, false);
        }
        if (!$isPatch || array_key_exists('max_participants', $input)) {
            $mp = $v->intRange($input, 'max_participants', 'Макс. участников', 1, 500, true, false);
            if ($mp !== null) {
                $finalMax = $mp;
            }
            $fields[] = 'max_participants = :max_participants';
            $params[':max_participants'] = $mp;
        }
        if (!$isPatch || array_key_exists('available_spots', $input)) {
            $as = $v->intRange($input, 'available_spots', 'Свободные места', 0, 500, false, false);
            if ($as !== null) {
                $finalAvailable = $as;
                $fields[] = 'available_spots = :available_spots';
                $params[':available_spots'] = $as;
            }
        }
        if (!$isPatch || array_key_exists('status', $input)) {
            $status = $v->enum($input, 'status', 'Статус', self::STATUSES, 'active', false);
            $fields[] = 'status = :status';
            $params[':status'] = $status;
        }

        if ($finalEndDate < $finalStartDate) {
            $v->addError('end_date', 'Дата окончания не может быть раньше даты начала.');
        }
        if ($finalAvailable > $finalMax) {
            $v->addError('available_spots', 'Свободные места не могут превышать максимум участников.');
        }

        if ($v->hasErrors()) {
            Response::error('VALIDATION_ERROR', 'Ошибка валидации данных тура.', 422, ['fields' => $v->errors()]);
        }

        if ($fields === []) {
            Response::json($this->formatTour($existing));
        }

        $fields[] = 'updated_at = :updated_at';
        $params[':updated_at'] = gmdate('Y-m-d H:i:s');

        $sql = 'UPDATE tours SET ' . implode(', ', $fields) . ' WHERE id = :id';
        $this->pdo->prepare($sql)->execute($params);

        Response::json($this->formatTour($this->fetchById($id)));
    }

    public function destroy(int $id): never
    {
        $existing = $this->fetchById($id);
        if (!$existing) {
            Response::error('NOT_FOUND', "Тур с ID {$id} не найден.", 404);
        }

        $activeStmt = $this->pdo->prepare("SELECT COUNT(*) FROM bookings WHERE tour_id = :id AND status != 'cancelled'");
        $activeStmt->execute([':id' => $id]);
        $activeCount = (int) $activeStmt->fetchColumn();

        if ($activeCount > 0) {
            Response::error(
                'CONFLICT',
                "Нельзя удалить тур «{$existing['title']}»: есть активные бронирования ({$activeCount} шт.).",
                409,
                ['active_bookings_count' => $activeCount]
            );
        }

        $totalStmt = $this->pdo->prepare('SELECT COUNT(*) FROM bookings WHERE tour_id = :id');
        $totalStmt->execute([':id' => $id]);
        $totalCount = (int) $totalStmt->fetchColumn();

        if ($totalCount > 0) {
            Response::error(
                'CONFLICT',
                "Нельзя удалить тур «{$existing['title']}»: в истории есть бронирования ({$totalCount} шт.). Сначала удалите их или переведите тур в архив.",
                409,
                ['bookings_count' => $totalCount]
            );
        }

        $this->pdo->prepare('DELETE FROM tours WHERE id = :id')->execute([':id' => $id]);
        Response::noContent();
    }

    private function countryExists(int $countryId): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM countries WHERE id = :id');
        $stmt->execute([':id' => $countryId]);
        return (bool) $stmt->fetchColumn();
    }

    private function fetchById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT
                t.*,
                c.name AS country_name,
                c.code AS country_code,
                c.continent AS country_continent,
                c.visa_required AS country_visa_required,
                c.currency AS country_currency,
                (SELECT COUNT(*) FROM bookings b WHERE b.tour_id = t.id AND b.status != 'cancelled') AS active_bookings_count
             FROM tours t
             JOIN countries c ON c.id = t.country_id
             WHERE t.id = :id"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    private function formatTour(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'country_id' => (int) $row['country_id'],
            'country' => [
                'id' => (int) $row['country_id'],
                'name' => $row['country_name'],
                'code' => $row['country_code'],
                'continent' => $row['country_continent'],
                'visa_required' => (bool) $row['country_visa_required'],
                'currency' => $row['country_currency'],
            ],
            'title' => $row['title'],
            'description' => $row['description'],
            'price' => round((float) $row['price'], 2),
            'duration_days' => (int) $row['duration_days'],
            'start_date' => $row['start_date'],
            'end_date' => $row['end_date'],
            'hotel_name' => $row['hotel_name'],
            'hotel_rating' => $row['hotel_rating'] !== null ? (int) $row['hotel_rating'] : null,
            'max_participants' => (int) $row['max_participants'],
            'available_spots' => (int) $row['available_spots'],
            'status' => $row['status'],
            'active_bookings_count' => isset($row['active_bookings_count']) ? (int) $row['active_bookings_count'] : 0,
            'created_at' => $row['created_at'],
            'updated_at' => $row['updated_at'],
        ];
    }
}
