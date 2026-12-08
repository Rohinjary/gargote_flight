<?php
declare(strict_types=1);

class OrderRepository
{
    private const PER_PAGE = 10;

    public function __construct(private PDO $pdo)
    {
    }

    public function availableProducts(): array
    {
        return $this->pdo->query(
            'SELECT products.id, products.name, products.price, categories.name AS category
             FROM products
             JOIN categories ON categories.id = products.category_id
             WHERE products.available = 1
               AND products.deleted_at IS NULL
               AND categories.deleted_at IS NULL
             ORDER BY categories.name COLLATE NOCASE, products.name COLLATE NOCASE'
        )->fetchAll();
    }

    public function paginate(
        string $search,
        string $status,
        string $dateFrom,
        string $dateTo,
        int $page
    ): array {
        $conditions = ['orders.deleted_at IS NULL'];
        $params = [];

        if ($search !== '') {
            if (ctype_digit($search)) {
                $conditions[] = '(CAST(orders.id AS TEXT) = :order_id
                    OR instr(lower(customers.name), lower(:customer_search)) > 0
                    OR instr(replace(COALESCE(customers.phone, \'\'), \' \', \'\'), :phone_search) > 0)';
                $params['order_id'] = $search;
                $params['customer_search'] = $search;
                $params['phone_search'] = preg_replace('/\s+/', '', $search);
            } else {
                $conditions[] = '(instr(lower(customers.name), lower(:customer_search)) > 0
                    OR instr(replace(COALESCE(customers.phone, \'\'), \' \', \'\'), :phone_search) > 0)';
                $params['customer_search'] = $search;
                $params['phone_search'] = preg_replace('/\s+/', '', $search);
            }
        }

        if ($status !== 'tous') {
            $conditions[] = 'orders.status = :status';
            $params['status'] = $status;
        }

        if ($dateFrom !== '') {
            $conditions[] = 'date(orders.created_at) >= :date_from';
            $params['date_from'] = $dateFrom;
        }

        if ($dateTo !== '') {
            $conditions[] = 'date(orders.created_at) <= :date_to';
            $params['date_to'] = $dateTo;
        }

        $where = $conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions);
        $from = 'FROM orders JOIN customers ON customers.id = orders.customer_id';

        $count = $this->pdo->prepare("SELECT COUNT(*) $from $where");
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max(1, $page), $pages);

        $statement = $this->pdo->prepare(
            "SELECT orders.id, orders.status, orders.created_at,
                    customers.name AS customer_name,
                    COALESCE((
                        SELECT SUM(order_lines.quantity * order_lines.unit_price)
                        FROM order_lines
                        WHERE order_lines.order_id = orders.id
                    ), 0) AS total
             $from
             $where
             ORDER BY orders.created_at DESC, orders.id DESC
             LIMIT :limit OFFSET :offset"
        );

        foreach ($params as $key => $value) {
            $statement->bindValue(':' . $key, $value, PDO::PARAM_STR);
        }
        $statement->bindValue(':limit', self::PER_PAGE, PDO::PARAM_INT);
        $statement->bindValue(':offset', ($page - 1) * self::PER_PAGE, PDO::PARAM_INT);
        $statement->execute();

        return [
            'orders' => $statement->fetchAll(),
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
        ];
    }

    /**
     * @param array<int, array{product_id: int, quantity: int, form_index?: int}> $lines
     */
    public function create(
        string $customerName,
        string $customerPhone,
        int $userId,
        string $idempotencyKey,
        array $lines
    ): int {
        $this->pdo->beginTransaction();

        try {
            $existingOrderId = $this->findByIdempotencyKey($idempotencyKey);
            if ($existingOrderId !== null) {
                $this->pdo->commit();
                return $existingOrderId;
            }

            $customerId = $this->findOrCreateCustomer($customerName, $customerPhone);

            $productStatement = $this->pdo->prepare(
                'SELECT products.name, products.price
                 FROM products
                 JOIN categories ON categories.id = products.category_id
                 WHERE products.id = :id
                   AND products.available = 1
                   AND products.deleted_at IS NULL
                   AND categories.deleted_at IS NULL'
            );

            $resolvedLines = [];
            $total = 0;
            foreach ($lines as $line) {
                $productStatement->execute(['id' => $line['product_id']]);
                $product = $productStatement->fetch();

                if ($product === false) {
                    throw new DomainException('Un produit sélectionné est indisponible ou introuvable.');
                }

                $unitPrice = (int) $product['price'];
                if ($line['quantity'] > intdiv(PHP_INT_MAX, $unitPrice)) {
                    throw new DomainException('Le montant de cette ligne dépasse la limite autorisée.');
                }

                $subtotal = $line['quantity'] * $unitPrice;
                if ($total > PHP_INT_MAX - $subtotal) {
                    throw new DomainException('Le montant total dépasse la limite autorisée.');
                }
                $total += $subtotal;

                $resolvedLines[] = [
                    'product_id' => $line['product_id'],
                    'product_name' => $product['name'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $unitPrice,
                ];
            }

            $orderStatement = $this->pdo->prepare(
                'INSERT INTO orders (customer_id, user_id, idempotency_key)
                 VALUES (:customer_id, :user_id, :idempotency_key)'
            );
            $orderStatement->execute([
                'customer_id' => $customerId,
                'user_id' => $userId,
                'idempotency_key' => $idempotencyKey,
            ]);
            $orderId = (int) $this->pdo->lastInsertId();

            $lineStatement = $this->pdo->prepare(
                'INSERT INTO order_lines
                    (order_id, product_id, product_name, quantity, unit_price)
                 VALUES
                    (:order_id, :product_id, :product_name, :quantity, :unit_price)'
            );

            foreach ($resolvedLines as $line) {
                $lineStatement->execute([
                    'order_id' => $orderId,
                    'product_id' => $line['product_id'],
                    'product_name' => $line['product_name'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                ]);
            }

            $this->pdo->commit();
            return $orderId;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            if ($exception instanceof PDOException) {
                $existingOrderId = $this->findByIdempotencyKey($idempotencyKey);
                if ($existingOrderId !== null) {
                    return $existingOrderId;
                }
            }

            throw $exception;
        }
    }

    private function findOrCreateCustomer(string $name, string $phone): int
    {
        $customers = $this->pdo->query(
            'SELECT id, phone FROM customers
             WHERE deleted_at IS NULL AND phone IS NOT NULL
             ORDER BY id'
        )->fetchAll();

        foreach ($customers as $customer) {
            $existingPhone = preg_replace('/\s+/', '', (string) $customer['phone']);
            if ($existingPhone === $phone) {
                return (int) $customer['id'];
            }
        }

        $statement = $this->pdo->prepare(
            'INSERT INTO customers (name, phone) VALUES (:name, :phone)'
        );
        $statement->execute(['name' => $name, 'phone' => $phone]);

        return (int) $this->pdo->lastInsertId();
    }

    public function findByIdempotencyKey(string $idempotencyKey): ?int
    {
        $statement = $this->pdo->prepare(
            'SELECT id FROM orders WHERE idempotency_key = :idempotency_key'
        );
        $statement->execute(['idempotency_key' => $idempotencyKey]);
        $orderId = $statement->fetchColumn();

        return $orderId === false ? null : (int) $orderId;
    }

    public function findById(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT orders.id, orders.status, orders.created_at,
                    customers.id AS customer_id, customers.name AS customer_name,
                    users.id AS user_id, users.nom AS user_nom, users.prenom AS user_prenom,
                    COALESCE(SUM(order_lines.quantity * order_lines.unit_price), 0) AS total
             FROM orders
             JOIN customers ON customers.id = orders.customer_id
             JOIN users ON users.id = orders.user_id
             LEFT JOIN order_lines ON order_lines.order_id = orders.id
             WHERE orders.id = :id AND orders.deleted_at IS NULL
             GROUP BY orders.id, orders.status, orders.created_at,
                      customers.id, customers.name, users.id, users.nom, users.prenom'
        );
        $statement->execute(['id' => $id]);
        $order = $statement->fetch();

        return $order === false ? null : $order;
    }

    public function findLines(int $orderId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT product_id, product_name, quantity, unit_price,
                    quantity * unit_price AS subtotal
             FROM order_lines
             WHERE order_id = :order_id
             ORDER BY id'
        );
        $statement->execute(['order_id' => $orderId]);

        return $statement->fetchAll();
    }
}
