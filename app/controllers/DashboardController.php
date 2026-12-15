<?php
declare(strict_types=1);

class DashboardController
{
    public static function index(): void
    {
        if (!Garde::verifier(['manager'])) {
            Flight::halt(403, 'Le tableau de bord est réservé aux gestionnaires.');
            return;
        }

        $zone = new DateTimeZone('Indian/Antananarivo');
        $today = new DateTimeImmutable('today', $zone);
        $utc = new DateTimeZone('UTC');
        $repository = new DashboardRepository(Flight::db());
        $createdToday = $repository->countCreatedBetween(
            $today->setTimezone($utc)->format('Y-m-d H:i:s'),
            $today->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:s')
        );
        $query = Flight::request()->query;
        $fromInput = $query->du ?? $today->modify('-6 days')->format('Y-m-d');
        $toInput = $query->au ?? $today->format('Y-m-d');

        $from = self::parseDate($fromInput, $zone);
        $to = self::parseDate($toInput, $zone);
        $error = '';

        if ($from === null || $to === null) {
            $error = t('Saisissez deux dates valides.');
        } elseif ($from > $to) {
            $error = t('La date de début doit précéder ou égaler la date de fin.');
        } elseif ($to >= $from->modify('+31 days')) {
            $error = t('Choisissez une période de 31 jours maximum.');
        }

        $counts = ['en_cours' => 0, 'servie' => 0, 'annulee' => 0];
        $dailySales = [];
        $sales = 0;

        if ($error === '') {
            for ($day = $from; $day <= $to; $day = $day->modify('+1 day')) {
                $dailySales[$day->format('Y-m-d')] = 0;
            }

            foreach ($repository->summarize($fromInput, $toInput) as $row) {
                $status = $row['status'];
                $counts[$status] += (int) $row['order_count'];

                if ($status === 'servie') {
                    $amount = (int) $row['sales'];
                    $dailySales[$row['day']] = $amount;
                    $sales += $amount;
                }
            }
        }

        page('dashboard/index', [
            'createdToday' => $createdToday,
            'lowStockCount' => (new ProductRepository(Flight::db()))->countLowStock(),
            'overdueCount' => (new OrderRepository(Flight::db()))->countOverdue(),
            'from' => is_string($fromInput) ? $fromInput : '',
            'to' => is_string($toInput) ? $toInput : '',
            'today' => $today->format('Y-m-d'),
            'error' => $error,
            'counts' => $counts,
            'dailySales' => $dailySales,
            'sales' => $sales,
            'average' => $counts['servie'] > 0 ? $sales / $counts['servie'] : 0,
        ], 'Tableau de bord');
    }

    private static function parseDate(mixed $value, DateTimeZone $zone): ?DateTimeImmutable
    {
        if (!is_string($value) || !preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $value)) {
            return null;
        }

        [$year, $month, $day] = array_map('intval', explode('-', $value));

        return checkdate($month, $day, $year)
            ? new DateTimeImmutable($value, $zone)
            : null;
    }
}
