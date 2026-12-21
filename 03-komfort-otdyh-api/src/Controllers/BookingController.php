<?php
declare(strict_types=1);

namespace KomfortOtdyh\Controllers;

use KomfortOtdyh\Response;
use KomfortOtdyh\Validator;
use PDO;

final class BookingController
{
    private const STATUSES = ['pending', 'confirmed', 'paid', 'cancelled'];

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function index(array $query): never
    {
        $where = [];
        $params = [];

        if (isset($query['client_id']) && $query['client_id'] !== '' && is_numeric($query['client_id'])) {
            $where[] = 'b.client_id = :client_id';
            $params[':client_id'] = (int) $query['client_id'];
        }

        if (isset($query['tour_id']) && $query['tour_id'] !== '' && is_numeric($query['tour_id'])) {
            $where[] = 'b.tour_id = :tour_id';
            $params[':tour_id'] = (int) $query['tour_id'];
        }

        if (!empty($query['status']) && is_string($query['status']) && in_array($query['status'], self::STATUSES, true)) {
            $where[] = 'b.status = :status';
            $params[':status'] = $query['status'];
        }

        $whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';
        $pg = Validator::pagination($query, 20, 100);

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM bookings b {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql = "SELECT
                    b.*,
                    cl.full_name AS client_full_name,
                    cl.email AS client_email,
                    cl.phone AS client_phone,
                    t.title AS tour_title,
                    t.price AS tour_price,
                    t.start_date AS tour_start_date,
                    t.end_date AS tour_end_date,
                    t.country_id AS country_id,
                    c.name AS country_name,
                    c.code AS country_code
                FROM bookings b
                JOIN clients cl ON cl.id = b.client_id
                JOIN tours t ON t.id = b.tour_id
                JOIN countries c ON c.id = t.country_id
                {$whereSql}
                ORDER BY b.booked_at DESC, b.id DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $pg['limit'], PDO::PARAM_INT);
        $stmt->bindValue(':offset', $pg['offset'], PDO::PARAM_INT);
        $stmt->execute();

        $items = array_map([$this, 'formatBooking'], $stmt->fetchAll());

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
            Response::error('NOT_FOUND', "Бронирование с ID {$id} не найдено.", 404);
        }

        Response::json($this->formatBooking($row));
    }

    public function store(): never
    {
        $input = Response::getJsonBody();
        $v = new Validator();

        $clientId = $v->intRange($input, 'client_id', 'Клиент', 1, 999999);
        $tourId = $v->intRange($input, 'tour_id', 'Тур', 1, 999999);
        $personsCount = $v->intRange($input, 'persons_count', 'Количество туристов', 1, 50);
        $status = $v->enum($input, 'status', 'Статус', self::STATUSES, 'pending');
        $notes = $v->optionalString($input, 'notes', 'Примечания', 2000);

        if ($v->hasErrors()) {
            Response::error('VALIDATION_ERROR', 'Ошибка валидации данных бронирования.', 422, ['fields' => $v->errors()]);
        }

        $this->pdo->beginTransaction();
        try {
            $clientStmt = $this->pdo->prepare('SELECT id FROM clients WHERE id = :id');
            $clientStmt->execute([':id' => $clientId]);
            if (!$clientStmt->fetchColumn()) {
                $this->pdo->rollBack();
                Response::error('NOT_FOUND', "Клиент с ID {$clientId} не найден.", 404);
            }

            $tourStmt = $this->pdo->prepare('SELECT * FROM tours WHERE id = :id');
            $tourStmt->execute([':id' => $tourId]);
            $tour = $tourStmt->fetch();
            if (!$tour) {
                $this->pdo->rollBack();
                Response::error('NOT_FOUND', "Тур с ID {$tourId} не найден.", 404);
            }

            if ($status !== 'cancelled') {
                if ($tour['status'] === 'archived' || $tour['status'] === 'draft') {
                    $this->pdo->rollBack();
                    Response::error('CONFLICT', 'Нельзя создать активное бронирование для черновика или архивного тура.', 409);
                }

                $available = (int) $tour['available_spots'];
                if ($available < $personsCount) {
                    $this->pdo->rollBack();
                    Response::error(
                        'CONFLICT',
                        "Недостаточно свободных мест в туре «{$tour['title']}». Доступно: {$available}, запрошено: {$personsCount}.",
                        409,
                        ['available_spots' => $available, 'requested' => $personsCount]
                    );
                }

                $newSpots = $available - $personsCount;
                $newTourStatus = $newSpots === 0 ? 'sold_out' : $tour['status'];
                $this->pdo->prepare(
                    'UPDATE tours SET available_spots = :spots, status = :status, updated_at = :now WHERE id = :id'
                )->execute([
                    ':spots' => $newSpots,
                    ':status' => $newTourStatus,
                    ':now' => gmdate('Y-m-d H:i:s'),
                    ':id' => $tourId,
                ]);
            }

            $totalPrice = round((float) $tour['price'] * $personsCount, 2);
            $now = gmdate('Y-m-d H:i:s');

            $insertStmt = $this->pdo->prepare(
                'INSERT INTO bookings (client_id, tour_id, persons_count, total_price, status, notes, booked_at, updated_at)
                 VALUES (:client_id, :tour_id, :persons_count, :total_price, :status, :notes, :booked_at, :updated_at)'
            );
            $insertStmt->execute([
                ':client_id' => $clientId,
                ':tour_id' => $tourId,
                ':persons_count' => $personsCount,
                ':total_price' => $totalPrice,
                ':status' => $status,
                ':notes' => $notes,
                ':booked_at' => $now,
                ':updated_at' => $now,
            ]);

            $newId = (int) $this->pdo->lastInsertId();
            $this->pdo->commit();
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        Response::json($this->formatBooking($this->fetchById($newId)), 201);
    }

    public function update(int $id, bool $isPatch): never
    {
        $input = Response::getJsonBody();
        $v = new Validator();

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('SELECT * FROM bookings WHERE id = :id');
            $stmt->execute([':id' => $id]);
            $existing = $stmt->fetch();

            if (!$existing) {
                $this->pdo->rollBack();
                Response::error('NOT_FOUND', "Бронирование с ID {$id} не найдено.", 404);
            }

            $oldClientId = (int) $existing['client_id'];
            $oldTourId = (int) $existing['tour_id'];
            $oldPersons = (int) $existing['persons_count'];
            $oldStatus = (string) $existing['status'];
            $oldNotes = $existing['notes'];

            $newClientId = (!$isPatch || array_key_exists('client_id', $input))
                ? $v->intRange($input, 'client_id', 'Клиент', 1, 999999, true, false)
                : $oldClientId;

            $newTourId = (!$isPatch || array_key_exists('tour_id', $input))
                ? $v->intRange($input, 'tour_id', 'Тур', 1, 999999, true, false)
                : $oldTourId;

            $newPersons = (!$isPatch || array_key_exists('persons_count', $input))
                ? $v->intRange($input, 'persons_count', 'Количество туристов', 1, 50, true, false)
                : $oldPersons;

            $newStatus = (!$isPatch || array_key_exists('status', $input))
                ? $v->enum($input, 'status', 'Статус', self::STATUSES, 'pending', false)
                : $oldStatus;

            $newNotes = (!$isPatch || array_key_exists('notes', $input))
                ? $v->optionalString($input, 'notes', 'Примечания', 2000)
                : $oldNotes;

            if ($v->hasErrors()) {
                $this->pdo->rollBack();
                Response::error('VALIDATION_ERROR', 'Ошибка валидации данных бронирования.', 422, ['fields' => $v->errors()]);
            }

            $clientCheck = $this->pdo->prepare('SELECT 1 FROM clients WHERE id = :id');
            $clientCheck->execute([':id' => $newClientId]);
            if (!$clientCheck->fetchColumn()) {
                $this->pdo->rollBack();
                Response::error('NOT_FOUND', "Клиент с ID {$newClientId} не найден.", 404);
            }

            $now = gmdate('Y-m-d H:i:s');
            $wasActive = $oldStatus !== 'cancelled';
            $isActive = $newStatus !== 'cancelled';

            // Сначала возвращаем места в старый тур, если бронирование было активным.
            if ($wasActive) {
                $this->pdo->prepare(
                    "UPDATE tours
                     SET available_spots = MIN(max_participants, available_spots + :persons),
                         status = CASE WHEN status = 'sold_out' THEN 'active' ELSE status END,
                         updated_at = :now
                     WHERE id = :id"
                )->execute([
                    ':persons' => $oldPersons,
                    ':now' => $now,
                    ':id' => $oldTourId,
                ]);
            }

            // Получаем актуальное состояние целевого тура.
            $tourStmt = $this->pdo->prepare('SELECT * FROM tours WHERE id = :id');
            $tourStmt->execute([':id' => $newTourId]);
            $targetTour = $tourStmt->fetch();
            if (!$targetTour) {
                $this->pdo->rollBack();
                Response::error('NOT_FOUND', "Тур с ID {$newTourId} не найден.", 404);
            }

            // Если бронирование остаётся или становится активным — резервируем места атомарно.
            if ($isActive) {
                if ($newTourId !== $oldTourId && in_array($targetTour['status'], ['archived', 'draft'], true)) {
                    $this->pdo->rollBack();
                    Response::error('CONFLICT', 'Нельзя перенести активное бронирование в черновик или архивный тур.', 409);
                }

                $available = (int) $targetTour['available_spots'];
                if ($available < $newPersons) {
                    $this->pdo->rollBack();
                    Response::error(
                        'CONFLICT',
                        "Недостаточно свободных мест в туре «{$targetTour['title']}». Доступно: {$available}, требуется: {$newPersons}.",
                        409,
                        ['available_spots' => $available, 'requested' => $newPersons]
                    );
                }

                $newSpots = $available - $newPersons;
                $newTourStatus = $newSpots === 0 ? 'sold_out' : $targetTour['status'];
                $this->pdo->prepare(
                    'UPDATE tours SET available_spots = :spots, status = :status, updated_at = :now WHERE id = :id'
                )->execute([
                    ':spots' => $newSpots,
                    ':status' => $newTourStatus,
                    ':now' => $now,
                    ':id' => $newTourId,
                ]);
            }

            $totalPrice = round((float) $targetTour['price'] * $newPersons, 2);

            $this->pdo->prepare(
                'UPDATE bookings
                 SET client_id = :client_id,
                     tour_id = :tour_id,
                     persons_count = :persons_count,
                     total_price = :total_price,
                     status = :status,
                     notes = :notes,
                     updated_at = :updated_at
                 WHERE id = :id'
            )->execute([
                ':client_id' => $newClientId,
                ':tour_id' => $newTourId,
                ':persons_count' => $newPersons,
                ':total_price' => $totalPrice,
                ':status' => $newStatus,
                ':notes' => $newNotes,
                ':updated_at' => $now,
                ':id' => $id,
            ]);

            $this->pdo->commit();
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        Response::json($this->formatBooking($this->fetchById($id)));
    }

    public function destroy(int $id): never
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('SELECT * FROM bookings WHERE id = :id');
            $stmt->execute([':id' => $id]);
            $existing = $stmt->fetch();

            if (!$existing) {
                $this->pdo->rollBack();
                Response::error('NOT_FOUND', "Бронирование с ID {$id} не найдено.", 404);
            }

            if ($existing['status'] !== 'cancelled') {
                $this->pdo->prepare(
                    "UPDATE tours
                     SET available_spots = MIN(max_participants, available_spots + :persons),
                         status = CASE WHEN status = 'sold_out' THEN 'active' ELSE status END,
                         updated_at = :now
                     WHERE id = :tour_id"
                )->execute([
                    ':persons' => (int) $existing['persons_count'],
                    ':now' => gmdate('Y-m-d H:i:s'),
                    ':tour_id' => (int) $existing['tour_id'],
                ]);
            }

            $this->pdo->prepare('DELETE FROM bookings WHERE id = :id')->execute([':id' => $id]);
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
                b.*,
                cl.full_name AS client_full_name,
                cl.email AS client_email,
                cl.phone AS client_phone,
                t.title AS tour_title,
                t.price AS tour_price,
                t.start_date AS tour_start_date,
                t.end_date AS tour_end_date,
                t.country_id AS country_id,
                c.name AS country_name,
                c.code AS country_code
             FROM bookings b
             JOIN clients cl ON cl.id = b.client_id
             JOIN tours t ON t.id = b.tour_id
             JOIN countries c ON c.id = t.country_id
             WHERE b.id = :id"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    private function formatBooking(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'client_id' => (int) $row['client_id'],
            'tour_id' => (int) $row['tour_id'],
            'persons_count' => (int) $row['persons_count'],
            'total_price' => round((float) $row['total_price'], 2),
            'status' => $row['status'],
            'notes' => $row['notes'],
            'client' => [
                'id' => (int) $row['client_id'],
                'full_name' => $row['client_full_name'],
                'email' => $row['client_email'],
                'phone' => $row['client_phone'],
            ],
            'tour' => [
                'id' => (int) $row['tour_id'],
                'title' => $row['tour_title'],
                'price' => round((float) $row['tour_price'], 2),
                'start_date' => $row['tour_start_date'],
                'end_date' => $row['tour_end_date'],
                'country_id' => (int) $row['country_id'],
                'country_name' => $row['country_name'],
                'country_code' => $row['country_code'],
            ],
            'booked_at' => $row['booked_at'],
            'updated_at' => $row['updated_at'],
        ];
    }
}
