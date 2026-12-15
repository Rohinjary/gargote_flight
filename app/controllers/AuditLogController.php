<?php
declare(strict_types=1);

class AuditLogController
{
    public static function index(): void
    {
        if (!Garde::verifier(['admin'])) {
            Flight::halt(403, 'Cette page est réservée aux administrateurs.');
            return;
        }

        $query = Flight::request()->query;
        $action = is_string($query->action) && isset(AuditLogRepository::ACTIONS[$query->action])
            ? $query->action
            : '';
        $userId = self::positiveInteger($query->utilisateur);
        $date = self::validDate($query->date);
        $page = self::positiveInteger($query->page) ?? 1;

        $repository = new AuditLogRepository(Flight::db());

        page('admin/journal', $repository->paginate($action, $userId, $date, $page) + [
            'actions' => AuditLogRepository::ACTIONS,
            'filters' => [
                'action' => $action,
                'utilisateur' => $userId === null ? '' : (string) $userId,
                'date' => $date,
            ],
        ], 'Journal des actions');
    }

    private static function positiveInteger(mixed $value): ?int
    {
        $number = is_string($value)
            ? filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
            : false;

        return $number === false ? null : $number;
    }

    private static function validDate(mixed $value): string
    {
        if (!is_string($value) || !preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $value)) {
            return '';
        }

        [$year, $month, $day] = array_map('intval', explode('-', $value));

        return checkdate($month, $day, $year) ? $value : '';
    }
}
