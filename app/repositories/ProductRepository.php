<?php
declare(strict_types=1);

class ProductRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function all(): array
    {
        return $this->pdo->query(
            'SELECT products.id, products.name, products.description, products.price,
                    products.available, products.category_id, categories.name AS category
             FROM products
             JOIN categories ON categories.id = products.category_id
             WHERE products.deleted_at IS NULL
             ORDER BY categories.name COLLATE NOCASE, products.name COLLATE NOCASE'
        )->fetchAll();
    }

    public function categories(): array
    {
        return $this->pdo->query(
            'SELECT id, name FROM categories
             WHERE deleted_at IS NULL
             ORDER BY name COLLATE NOCASE'
        )->fetchAll();
    }

    public function categoryIsActive(int $categoryId): bool
    {
        $statement = $this->pdo->prepare(
            'SELECT 1 FROM categories WHERE id = :id AND deleted_at IS NULL'
        );
        $statement->execute(['id' => $categoryId]);

        return $statement->fetchColumn() !== false;
    }

    public function findById(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, category_id, name, description, price, available
             FROM products
             WHERE id = :id AND deleted_at IS NULL'
        );
        $statement->execute(['id' => $id]);
        $product = $statement->fetch();

        return $product === false ? null : $product;
    }

    public function create(
        int $categoryId,
        string $name,
        ?string $description,
        int $price,
        int $available
    ): void {
        $statement = $this->pdo->prepare(
            'INSERT INTO products (category_id, name, description, price, available)
             VALUES (:category_id, :name, :description, :price, :available)'
        );
        $statement->execute([
            'category_id' => $categoryId,
            'name' => $name,
            'description' => $description,
            'price' => $price,
            'available' => $available,
        ]);
    }

    public function update(
        int $id,
        int $categoryId,
        string $name,
        ?string $description,
        int $price,
        int $available
    ): bool {
        $statement = $this->pdo->prepare(
            'UPDATE products
             SET category_id = :category_id,
                 name = :name,
                 description = :description,
                 price = :price,
                 available = :available
             WHERE id = :id AND deleted_at IS NULL'
        );
        $statement->execute([
            'id' => $id,
            'category_id' => $categoryId,
            'name' => $name,
            'description' => $description,
            'price' => $price,
            'available' => $available,
        ]);

        return $statement->rowCount() === 1;
    }

    public function archive(int $id): bool
    {
        $statement = $this->pdo->prepare(
            'UPDATE products
             SET deleted_at = CURRENT_TIMESTAMP, available = 0
             WHERE id = :id AND deleted_at IS NULL'
        );
        $statement->execute(['id' => $id]);

        return $statement->rowCount() === 1;
    }
}
