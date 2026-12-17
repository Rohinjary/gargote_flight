<?php
declare(strict_types=1);

class Category
{
    public const ATTRIBUTES = 'id, name, deleted_at';

    public function __construct(private PDO $pdo)
    {
    }

    public function all(): array
    {
        return $this->pdo->query(
            'SELECT categories.id, categories.name, categories.deleted_at,
                    COUNT(products.id) AS active_products
             FROM categories
             LEFT JOIN products
               ON products.category_id = categories.id
              AND products.available = 1
              AND products.deleted_at IS NULL
             GROUP BY categories.id, categories.name, categories.deleted_at
             ORDER BY categories.deleted_at IS NOT NULL, categories.name COLLATE NOCASE'
        )->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT ' . self::ATTRIBUTES . ' FROM categories WHERE id = :id'
        );
        $statement->execute(['id' => $id]);
        $category = $statement->fetch();

        return $category === false ? null : $category;
    }

    public function nameExists(string $name, ?int $exceptId = null): bool
    {
        $statement = $this->pdo->prepare(
            'SELECT 1 FROM categories
             WHERE name = :name COLLATE NOCASE
               AND (:except_id IS NULL OR id <> :except_id)
             LIMIT 1'
        );
        $statement->execute([
            'name' => $name,
            'except_id' => $exceptId,
        ]);

        return $statement->fetchColumn() !== false;
    }

    public function create(string $name): void
    {
        $statement = $this->pdo->prepare('INSERT INTO categories (name) VALUES (:name)');
        $statement->execute(['name' => $name]);
    }

    public function update(int $id, string $name): bool
    {
        $statement = $this->pdo->prepare(
            'UPDATE categories
             SET name = :name
             WHERE id = :id AND deleted_at IS NULL'
        );
        $statement->execute(['id' => $id, 'name' => $name]);

        return $statement->rowCount() === 1;
    }

    public function activeProductCount(int $id): int
    {
        $statement = $this->pdo->prepare(
            'SELECT COUNT(*) FROM products
             WHERE category_id = :id AND available = 1 AND deleted_at IS NULL'
        );
        $statement->execute(['id' => $id]);

        return (int) $statement->fetchColumn();
    }

    public function archive(int $id): bool
    {
        $statement = $this->pdo->prepare(
            'UPDATE categories
             SET deleted_at = CURRENT_TIMESTAMP
             WHERE id = :id
               AND deleted_at IS NULL
               AND NOT EXISTS (
                   SELECT 1 FROM products
                   WHERE products.category_id = categories.id
                     AND products.available = 1
                     AND products.deleted_at IS NULL
               )'
        );
        $statement->execute(['id' => $id]);

        return $statement->rowCount() === 1;
    }
}
