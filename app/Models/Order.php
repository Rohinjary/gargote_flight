<?php
declare(strict_types=1);

require_once __DIR__ . '/OrderReporting.php';

class Order
{
    /**
     * Valide les champs communs saisis pour un client de commande.
     * Les validations propres aux lignes et aux identifiants restent complémentaires.
     *
     * @return array<string, string>
     */
    public static function valider(array $data): array
    {
        $errors = [];
        if (array_key_exists('customer_id', $data) || array_key_exists('user_id', $data)) {
            foreach (['customer_id', 'user_id'] as $field) {
                if (filter_var($data[$field] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
                    $errors[$field] = 'entier positif attendu';
                }
            }
        } else {
            $name = $data['customer_name'] ?? null;
            if (!is_string($name) || trim($name) === '') {
                $errors['customer_name'] = 'Saisissez le nom du client.';
            }

            $phone = $data['customer_phone'] ?? null;
            $normalizedPhone = is_string($phone) ? preg_replace('/\s+/', '', trim($phone)) : '';
            if ($normalizedPhone === '') {
                $errors['customer_phone'] = 'Saisissez le numéro de téléphone du client.';
            } elseif (!preg_match('/\A\+?[0-9]{8,15}\z/', $normalizedPhone)) {
                $errors['customer_phone'] = 'Saisissez de 8 à 15 chiffres, avec un + initial si nécessaire.';
            }
        }

        if (isset($data['status']) && !in_array($data['status'], ['en_cours', 'servie', 'annulee'], true)) {
            $errors['status'] = 'statut invalide';
        }
        if (isset($data['idempotency_key']) && !is_string($data['idempotency_key'])) {
            $errors['idempotency_key'] = 'chaîne attendue';
        }

        return $errors;
    }

    public const ATTRIBUTES = 'orders.id, orders.customer_id, orders.user_id, orders.status,
        orders.created_at, orders.updated_at, orders.served_at, orders.cancelled_at,
        orders.cancellation_reason, orders.deleted_at';

    public const LINE_ATTRIBUTES = 'product_id, product_name, quantity, unit_price';

    private const PER_PAGE = 10;

    public const OVERDUE_MINUTES = 30;

    private const OVERDUE = "orders.status = 'en_cours' AND orders.deleted_at IS NULL
        AND orders.created_at <= datetime('now', '-" . self::OVERDUE_MINUTES . " minutes')";

    public function countOverdue(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM orders WHERE ' . self::OVERDUE)->fetchColumn();
    }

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

    public function productsForOrder(int $orderId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT products.id, products.name, products.price, categories.name AS category,
                    products.available, products.deleted_at
             FROM products
             JOIN categories ON categories.id = products.category_id
             WHERE (
                   (
                       products.deleted_at IS NULL
                       AND categories.deleted_at IS NULL
                       AND products.available = 1
                   )
                   OR products.id IN (
                       SELECT product_id FROM order_lines WHERE order_id = :order_id
                   )
               )
             ORDER BY categories.name COLLATE NOCASE, products.name COLLATE NOCASE'
        );
        $statement->execute(['order_id' => $orderId]);

        return $statement->fetchAll();
    }

    public function paginate(
        string $search,
        string $status,
        string $dateFrom,
        string $dateTo,
        int $page,
        ?int $userId,
        bool $overdueOnly = false
    ): array {
        $conditions = [$status === 'annulee'
            ? OrderReporting::REPORTABLE
            : 'orders.deleted_at IS NULL'];
        $params = [];

        if ($overdueOnly) {
            $conditions[] = self::OVERDUE;
        }

        if ($userId !== null) {
            $conditions[] = 'orders.user_id = :user_id';
            $params['user_id'] = $userId;
        }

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
            $conditions[] = OrderReporting::LOCAL_DAY . ' >= :date_from';
            $params['date_from'] = $dateFrom;
        }

        if ($dateTo !== '') {
            $conditions[] = OrderReporting::LOCAL_DAY . ' <= :date_to';
            $params['date_to'] = $dateTo;
        }

        $where = $conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions);
        $from = 'FROM orders JOIN customers ON customers.id = orders.customer_id';

        $count = $this->pdo->prepare("SELECT COUNT(*) $from $where");
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max(1, $page), $pages);

        $daySql = OrderReporting::LOCAL_DAY;
        $totalSql = OrderReporting::ORDER_TOTAL;
        $statement = $this->pdo->prepare(
            "SELECT orders.id, orders.status, orders.created_at,
                    customers.name AS customer_name,
                    $daySql AS report_day,
                    $totalSql AS total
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
            'SELECT ' . self::ATTRIBUTES . ',
                    customers.name AS customer_name,
                    users.nom AS user_nom, users.prenom AS user_prenom,
                    COALESCE(SUM(order_lines.quantity * order_lines.unit_price), 0) AS total
             FROM orders
             JOIN customers ON customers.id = orders.customer_id
             JOIN users ON users.id = orders.user_id
             LEFT JOIN order_lines ON order_lines.order_id = orders.id
             WHERE orders.id = :id
             GROUP BY orders.id, orders.status, orders.created_at,
                      orders.cancelled_at, orders.cancellation_reason, orders.deleted_at,
                      customers.id, customers.name, users.id, users.nom, users.prenom'
        );
        $statement->execute(['id' => $id]);
        $order = $statement->fetch();

        return $order === false ? null : $order;
    }

    public function findLines(int $orderId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT ' . self::LINE_ATTRIBUTES . ',
                    quantity * unit_price AS subtotal
             FROM order_lines
             WHERE order_id = :order_id
             ORDER BY id'
        );
        $statement->execute(['order_id' => $orderId]);

        return $statement->fetchAll();
    }

    public function statusHistoryForOrder(int $orderId): array
    {
        $statement = $this->pdo->prepare(
            "SELECT history.old_status, history.new_status,
                    datetime(history.changed_at, '+3 hours') AS changed_at,
                    actor.prenom || ' ' || actor.nom AS user_name
             FROM order_status_history AS history
             JOIN users AS actor ON actor.id = history.user_id
             WHERE history.order_id = :order_id
             ORDER BY history.changed_at, history.id"
        );
        $statement->execute(['order_id' => $orderId]);

        return $statement->fetchAll();
    }

    public function updateLines(int $orderId, array $lines): bool
    {
        $this->pdo->beginTransaction();

        try {
            $lock = $this->pdo->prepare(
                "UPDATE orders
                 SET updated_at = CURRENT_TIMESTAMP
                 WHERE id = :id AND status = 'en_cours' AND deleted_at IS NULL"
            );
            $lock->execute(['id' => $orderId]);
            if ($lock->rowCount() !== 1) {
                $this->pdo->rollBack();
                return false;
            }

            $existingStatement = $this->pdo->prepare(
                'SELECT product_id, product_name, unit_price
                 FROM order_lines
                 WHERE order_id = :order_id'
            );
            $existingStatement->execute(['order_id' => $orderId]);
            $existingLines = [];
            foreach ($existingStatement->fetchAll() as $line) {
                $existingLines[(int) $line['product_id']] = [
                    'product_name' => $line['product_name'],
                    'unit_price' => (int) $line['unit_price'],
                ];
            }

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
                $productId = $line['product_id'];

                if (array_key_exists($productId, $existingLines)) {
                    $productName = $existingLines[$productId]['product_name'];
                    $unitPrice = $existingLines[$productId]['unit_price'];
                } else {
                    $productStatement->execute(['id' => $productId]);
                    $product = $productStatement->fetch();
                    if ($product === false) {
                        throw new DomainException('Un nouveau produit sélectionné est indisponible ou introuvable.');
                    }
                    $productName = $product['name'];
                    $unitPrice = (int) $product['price'];
                }

                if ($line['quantity'] > intdiv(PHP_INT_MAX, $unitPrice)) {
                    throw new DomainException('Le montant de cette ligne dépasse la limite autorisée.');
                }
                $subtotal = $line['quantity'] * $unitPrice;
                if ($total > PHP_INT_MAX - $subtotal) {
                    throw new DomainException('Le montant total dépasse la limite autorisée.');
                }
                $total += $subtotal;

                $resolvedLines[] = [
                    'product_id' => $productId,
                    'product_name' => $productName,
                    'quantity' => $line['quantity'],
                    'unit_price' => $unitPrice,
                ];
            }

            $deleteStatement = $this->pdo->prepare(
                'DELETE FROM order_lines WHERE order_id = :order_id'
            );
            $deleteStatement->execute(['order_id' => $orderId]);

            $insertStatement = $this->pdo->prepare(
                'INSERT INTO order_lines
                    (order_id, product_id, product_name, quantity, unit_price)
                 VALUES
                    (:order_id, :product_id, :product_name, :quantity, :unit_price)'
            );
            foreach ($resolvedLines as $line) {
                $insertStatement->execute([
                    'order_id' => $orderId,
                    'product_id' => $line['product_id'],
                    'product_name' => $line['product_name'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                ]);
            }

            $this->pdo->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    private function findProductForHistoricalLine(int $productId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT name FROM products WHERE id = :id'
        );
        $statement->execute(['id' => $productId]);
        $name = $statement->fetchColumn();

        return $name === false ? null : ['name' => $name];
    }

    public function serve(int $orderId): bool
    {
        $this->pdo->beginTransaction();
        try {
            $statement = $this->pdo->prepare(
                "UPDATE orders
                 SET status = 'servie',
                     served_at = CURRENT_TIMESTAMP,
                     updated_at = CURRENT_TIMESTAMP
                 WHERE id = :id
                   AND status = 'en_cours'
                   AND deleted_at IS NULL
                   AND created_at <= CURRENT_TIMESTAMP"
            );
            $statement->execute(['id' => $orderId]);
            if ($statement->rowCount() !== 1) {
                $this->pdo->commit();
                return false;
            }

            $this->pdo->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function cancel(int $orderId, string $reason): bool
    {
        $this->pdo->beginTransaction();
        try {
            $statement = $this->pdo->prepare(
                "UPDATE orders
                 SET status = 'annulee',
                     cancelled_at = CURRENT_TIMESTAMP,
                     cancellation_reason = :reason,
                     deleted_at = CURRENT_TIMESTAMP,
                     updated_at = CURRENT_TIMESTAMP
                 WHERE id = :id
                   AND status = 'en_cours'
                   AND deleted_at IS NULL
                   AND created_at <= CURRENT_TIMESTAMP"
            );
            $statement->execute([
                'id' => $orderId,
                'reason' => $reason,
            ]);
            if ($statement->rowCount() !== 1) {
                $this->pdo->commit();
                return false;
            }

            $this->pdo->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function lister(): array
    {
        return $this->pdo->query(
            'SELECT * FROM orders WHERE deleted_at IS NULL ORDER BY id'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function trouver(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM orders WHERE id = :id AND deleted_at IS NULL'
        );
        $statement->execute(['id' => $id]);
        $commande = $statement->fetch(PDO::FETCH_ASSOC);
        return $commande === false ? null : $commande;
    }

    public function creer(array $data): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO orders (customer_id, user_id, idempotency_key, status)
             VALUES (:customer_id, :user_id, :idempotency_key, :status)'
        );
        $statement->execute([
            'customer_id' => $data['customer_id'],
            'user_id' => $data['user_id'],
            'idempotency_key' => $data['idempotency_key'],
            'status' => $data['status'],
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function modifier(int $id, array $data): bool
    {
        $statement = $this->pdo->prepare(
            'UPDATE orders
             SET customer_id = :customer_id,
                 user_id = :user_id,
                 idempotency_key = :idempotency_key,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = :id AND deleted_at IS NULL AND status = \'en_cours\''
        );
        $statement->execute([
            'id' => $id,
            'customer_id' => $data['customer_id'],
            'user_id' => $data['user_id'],
            'idempotency_key' => $data['idempotency_key'],
        ]);
        return $statement->rowCount() > 0;
    }

    public function supprimer(int $id): bool
    {
        $statement = $this->pdo->prepare(
            'UPDATE orders
             SET status = \'annulee\',
                 cancelled_at = CURRENT_TIMESTAMP,
                 cancellation_reason = \'Supprimée via l’API\',
                 deleted_at = CURRENT_TIMESTAMP,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = :id AND deleted_at IS NULL AND status = \'en_cours\''
        );
        $statement->execute(['id' => $id]);
        return $statement->rowCount() > 0;
    }
}
