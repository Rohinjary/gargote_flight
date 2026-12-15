<?php
declare(strict_types=1);

require_once __DIR__ . '/OrderReporting.php';

class Dashboard
{
    public function __construct(private PDO $pdo)
    {
    }

    public function countCreatedBetween(string $fromUtc, string $toUtc): int
    {
        $statement = $this->pdo->prepare(
            'SELECT COUNT(*) FROM orders
             WHERE created_at >= :date_from AND created_at < :date_to'
        );
        $statement->execute(['date_from' => $fromUtc, 'date_to' => $toUtc]);

        return (int) $statement->fetchColumn();
    }

    /** @return list<array{day: string, status: string, order_count: int, sales: int}> */
    public function summarize(string $from, string $to): array
    {
        $daySql = OrderReporting::LOCAL_DAY;
        $visibleSql = OrderReporting::REPORTABLE;
        $totalSql = OrderReporting::ORDER_TOTAL;

        $statement = $this->pdo->prepare(
            "SELECT $daySql AS day,
                    orders.status,
                    COUNT(*) AS order_count,
                    SUM(CASE WHEN orders.status = 'servie'
                             THEN $totalSql ELSE 0 END) AS sales
             FROM orders
             JOIN customers ON customers.id = orders.customer_id
             WHERE $visibleSql
               AND $daySql BETWEEN :date_from AND :date_to
             GROUP BY day, orders.status
             ORDER BY day, orders.status"
        );
        $statement->execute(['date_from' => $from, 'date_to' => $to]);

        return $statement->fetchAll();
    }
}
