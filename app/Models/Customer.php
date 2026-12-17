<?php
declare(strict_types=1);

class Customer
{
    public const ATTRIBUTES = 'id, name, phone, created_at, updated_at, deleted_at';
    private const LIST_ATTRIBUTES = 'id, name, phone, deleted_at';

    public function __construct(private PDO $pdo)
    {
    }

    public function paginate(
        string $search,
        string $archive,
        string $sort,
        string $direction,
        int $page,
        int $perPage = 10
    ): array {
        $perPage = max(1, min(50, $perPage));
        $column = $sort === 'telephone' ? 'phone' : 'name';
        $order = $direction === 'desc' ? 'DESC' : 'ASC';

        $conditions = match ($archive) {
            'archives' => ['deleted_at IS NOT NULL'],
            'tous' => [],
            default => ['deleted_at IS NULL'],
        };

        $params = [];

        if ($search !== '') {
            $conditions[] = "(instr(lower(name), lower(:name_search)) > 0
                OR instr(replace(COALESCE(phone, ''), ' ', ''), :phone_search) > 0)";

            $params['name_search'] = $search;
            $params['phone_search'] = preg_replace('/\s+/', '', $search);
        }

        $where = $conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions);

        $count = $this->pdo->prepare("SELECT COUNT(*) FROM customers $where");
        $count->execute($params);

        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);

        $statement = $this->pdo->prepare(
            "SELECT " . self::LIST_ATTRIBUTES . "
            FROM customers $where
            ORDER BY $column COLLATE NOCASE $order, id ASC
            LIMIT :limit OFFSET :offset"
        );

        foreach ($params as $key => $value) {
            $statement->bindValue(':' . $key, $value, PDO::PARAM_STR);
        }

        $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $statement->execute();

        return [
            'customers' => $statement->fetchAll(),
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
        ];
    }

    public function findById(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT ' . self::ATTRIBUTES . ' FROM customers WHERE id = :id'
        );
        $statement->execute(['id' => $id]);

        $customer = $statement->fetch();

        return $customer === false ? null : $customer;
    }

    public function findOrders(int $customerId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT o.id, o.status, o.created_at,
                    COALESCE(SUM(ol.quantity * ol.unit_price), 0) AS total
            FROM orders o
            LEFT JOIN order_lines ol ON ol.order_id = o.id
            WHERE o.customer_id = :customer_id
            GROUP BY o.id, o.status, o.created_at
            ORDER BY o.created_at DESC, o.id DESC'
        );
        $statement->execute(['customer_id' => $customerId]);

        return $statement->fetchAll();
    }

    public function create(string $name, ?string $phone): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO customers (name, phone) VALUES (:name, :phone)'
        );
        $statement->execute([
            'name' => $name,
            'phone' => $phone,
        ]);
    }

    public function update(int $id, string $name, ?string $phone): bool
    {
        $statement = $this->pdo->prepare(
            'UPDATE customers
            SET name = :name, phone = :phone, updated_at = CURRENT_TIMESTAMP
            WHERE id = :id AND deleted_at IS NULL'
        );
        $statement->execute([
            'id' => $id,
            'name' => $name,
            'phone' => $phone,
        ]);

        return $statement->rowCount() === 1;
    }

    public function archive(int $id): bool
    {
        $statement = $this->pdo->prepare(
            'UPDATE customers
            SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
            WHERE id = :id AND deleted_at IS NULL'
        );
        $statement->execute(['id' => $id]);

        return $statement->rowCount() === 1;
    }
}
