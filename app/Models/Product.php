<?php
declare(strict_types=1);

class Product
{
    public const ATTRIBUTES = 'id, category_id, name, description, price, available, stock_quantity, deleted_at';

    public const LOW_STOCK_THRESHOLD = 5;

    private const LOW_STOCK = 'products.stock_quantity <= ' . self::LOW_STOCK_THRESHOLD
        . ' AND categories.deleted_at IS NULL';

    public function __construct(private PDO $pdo)
    {
    }

    public function all(bool $lowStock = false): array
    {
        $filter = $lowStock ? 'AND ' . self::LOW_STOCK : '';

        return $this->pdo->query(
            "SELECT products.id, products.name, products.description, products.price,
                    products.available, products.stock_quantity, products.category_id, categories.name AS category
             FROM products
             JOIN categories ON categories.id = products.category_id
             WHERE products.deleted_at IS NULL
             $filter
             ORDER BY categories.name COLLATE NOCASE, products.name COLLATE NOCASE"
        )->fetchAll();
    }

    public function countLowStock(): int
    {
        return (int) $this->pdo->query(
            'SELECT COUNT(*) FROM products
             JOIN categories ON categories.id = products.category_id
             WHERE products.deleted_at IS NULL AND ' . self::LOW_STOCK
        )->fetchColumn();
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
            'SELECT ' . self::ATTRIBUTES . '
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
        int $available,
        ?int $stockQuantity = null
    ): void {
        $statement = $this->pdo->prepare(
            'INSERT INTO products (category_id, name, description, price, available, stock_quantity)
             VALUES (:category_id, :name, :description, :price, :available, :stock_quantity)'
        );
        $statement->execute([
            'category_id' => $categoryId,
            'name' => $name,
            'description' => $description,
            'price' => $price,
            'available' => $available,
            'stock_quantity' => $stockQuantity,
        ]);
    }

    public function update(
        int $id,
        int $categoryId,
        string $name,
        ?string $description,
        int $price,
        int $available,
        ?int $stockQuantity = null
    ): bool {
        $statement = $this->pdo->prepare(
            'UPDATE products
             SET category_id = :category_id,
                 name = :name,
                 description = :description,
                 price = :price,
                 available = :available,
                 stock_quantity = :stock_quantity
             WHERE id = :id AND deleted_at IS NULL'
        );
        $statement->execute([
            'id' => $id,
            'category_id' => $categoryId,
            'name' => $name,
            'description' => $description,
            'price' => $price,
            'available' => $available,
            'stock_quantity' => $stockQuantity,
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
