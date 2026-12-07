<?php
declare(strict_types=1);

class CustomerRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function findActive(): array
    {
        return $this->pdo->query(
            'SELECT id, name, phone
             FROM customers
             WHERE deleted_at IS NULL
             ORDER BY name COLLATE NOCASE, id'
        )->fetchAll();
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
}