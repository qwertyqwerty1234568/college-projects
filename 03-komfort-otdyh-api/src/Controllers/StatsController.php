<?php
declare(strict_types=1);

namespace KomfortOtdyh\Controllers;

use KomfortOtdyh\Database;
use KomfortOtdyh\Response;
use PDO;

final class StatsController
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function health(): never
    {
        $dbOk = false;
        try {
            $this->pdo->query('SELECT 1')->fetchColumn();
            $dbOk = true;
        } catch (\Throwable) {
            $dbOk = false;
        }

        Response::json([
            'status' => $dbOk ? 'ok' : 'degraded',
            'service' => 'КомфортОтдых REST API',
            'version' => '1.0.0',
            'database' => $dbOk ? 'connected' : 'error',
            'driver' => 'sqlite',
            'db_file' => basename(Database::getDbPath()),
            'timestamp' => gmdate('Y-m-d\TH:i:s\Z'),
        ], $dbOk ? 200 : 503);
    }

    public function stats(): never
    {
        $countriesCount = (int) $this->pdo->query('SELECT COUNT(*) FROM countries')->fetchColumn();
        $clientsCount = (int) $this->pdo->query('SELECT COUNT(*) FROM clients')->fetchColumn();
        $toursCount = (int) $this->pdo->query('SELECT COUNT(*) FROM tours')->fetchColumn();
        $activeToursCount = (int) $this->pdo->query("SELECT COUNT(*) FROM tours WHERE status = 'active'")->fetchColumn();
        $bookingsCount = (int) $this->pdo->query('SELECT COUNT(*) FROM bookings')->fetchColumn();

        $totalRevenue = (float) $this->pdo->query(
            "SELECT COALESCE(SUM(total_price), 0) FROM bookings WHERE status IN ('confirmed', 'paid')"
        )->fetchColumn();

        $paidRevenue = (float) $this->pdo->query(
            "SELECT COALESCE(SUM(total_price), 0) FROM bookings WHERE status = 'paid'"
        )->fetchColumn();

        $pendingRevenue = (float) $this->pdo->query(
            "SELECT COALESCE(SUM(total_price), 0) FROM bookings WHERE status = 'pending'"
        )->fetchColumn();

        $availableSpots = (int) $this->pdo->query(
            "SELECT COALESCE(SUM(available_spots), 0) FROM tours WHERE status = 'active'"
        )->fetchColumn();

        $bookingsByStatus = [
            'pending' => 0,
            'confirmed' => 0,
            'paid' => 0,
            'cancelled' => 0,
        ];
        $statusRows = $this->pdo->query('SELECT status, COUNT(*) AS cnt FROM bookings GROUP BY status')->fetchAll();
        foreach ($statusRows as $row) {
            $bookingsByStatus[$row['status']] = (int) $row['cnt'];
        }

        $topCountries = $this->pdo->query(
            "SELECT
                c.id,
                c.name,
                c.code,
                c.continent,
                COUNT(DISTINCT t.id) AS tours_count,
                COUNT(b.id) AS bookings_count,
                COALESCE(SUM(CASE WHEN b.status IN ('confirmed', 'paid') THEN b.total_price ELSE 0 END), 0) AS revenue
             FROM countries c
             LEFT JOIN tours t ON t.country_id = c.id
             LEFT JOIN bookings b ON b.tour_id = t.id
             GROUP BY c.id
             ORDER BY bookings_count DESC, tours_count DESC, c.name ASC
             LIMIT 8"
        )->fetchAll();

        foreach ($topCountries as &$country) {
            $country['id'] = (int) $country['id'];
            $country['tours_count'] = (int) $country['tours_count'];
            $country['bookings_count'] = (int) $country['bookings_count'];
            $country['revenue'] = round((float) $country['revenue'], 2);
        }
        unset($country);

        $recentBookings = $this->pdo->query(
            "SELECT
                b.id,
                b.persons_count,
                b.total_price,
                b.status,
                b.booked_at,
                cl.id AS client_id,
                cl.full_name AS client_name,
                t.id AS tour_id,
                t.title AS tour_title,
                c.name AS country_name,
                c.code AS country_code
             FROM bookings b
             JOIN clients cl ON cl.id = b.client_id
             JOIN tours t ON t.id = b.tour_id
             JOIN countries c ON c.id = t.country_id
             ORDER BY b.booked_at DESC, b.id DESC
             LIMIT 6"
        )->fetchAll();

        foreach ($recentBookings as &$booking) {
            $booking['id'] = (int) $booking['id'];
            $booking['client_id'] = (int) $booking['client_id'];
            $booking['tour_id'] = (int) $booking['tour_id'];
            $booking['persons_count'] = (int) $booking['persons_count'];
            $booking['total_price'] = round((float) $booking['total_price'], 2);
        }
        unset($booking);

        Response::json([
            'counts' => [
                'countries' => $countriesCount,
                'clients' => $clientsCount,
                'tours' => $toursCount,
                'active_tours' => $activeToursCount,
                'bookings' => $bookingsCount,
                'available_spots' => $availableSpots,
            ],
            'revenue' => [
                'total_confirmed_paid' => round($totalRevenue, 2),
                'paid' => round($paidRevenue, 2),
                'pending' => round($pendingRevenue, 2),
                'currency' => 'RUB',
            ],
            'bookings_by_status' => $bookingsByStatus,
            'top_countries' => $topCountries,
            'recent_bookings' => $recentBookings,
        ]);
    }
}
