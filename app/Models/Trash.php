<?php
declare(strict_types=1);

class Trash
{
    public const ATTRIBUTES = 'type, id, name, deleted_at';

    public const TYPES = [
        'client' => 'Client',
        'categorie' => 'Catégorie',
        'produit' => 'Produit',
        'commande' => 'Commande',
    ];

    private const TABLES = [
        'client' => 'customers',
        'categorie' => 'categories',
        'produit' => 'products',
        'commande' => 'orders',
    ];

    public function __construct(private PDO $pdo)
    {
    }

    public function archived(): array
    {
        $queries = [];
        foreach (self::TABLES as $type => $table) {
            $name = $type === 'commande' ? "'Commande #' || id" : 'name';
            $queries[] = "SELECT '$type' AS type, id, $name AS name, deleted_at
                          FROM $table WHERE deleted_at IS NOT NULL";
        }

        return $this->pdo->query(
            'SELECT ' . self::ATTRIBUTES . ' FROM (' . implode(' UNION ALL ', $queries)
            . ') ORDER BY deleted_at DESC, type, id DESC'
        )->fetchAll();
    }

    public function findArchived(string $type, int $id): ?array
    {
        $table = self::TABLES[$type];
        $name = $type === 'commande' ? "'Commande #' || id" : 'name';
        $statement = $this->pdo->prepare(
            "SELECT id, $name AS name FROM $table WHERE id = :id AND deleted_at IS NOT NULL"
        );
        $statement->execute(['id' => $id]);
        $item = $statement->fetch();

        return $item === false ? null : $item;
    }

    public function restore(string $type, int $id): bool
    {
        $table = self::TABLES[$type];
        $condition = match ($type) {
            'produit' => 'AND EXISTS (
                SELECT 1 FROM categories WHERE id = products.category_id AND deleted_at IS NULL
            )',
            'commande' => 'AND EXISTS (
                SELECT 1 FROM customers WHERE id = orders.customer_id AND deleted_at IS NULL
            )',
            default => '',
        };
        $set = in_array($type, ['client', 'commande'], true)
            ? 'deleted_at = NULL, updated_at = CURRENT_TIMESTAMP'
            : 'deleted_at = NULL';
        $statement = $this->pdo->prepare(
            "UPDATE $table SET $set WHERE id = :id AND deleted_at IS NOT NULL $condition"
        );
        $statement->execute(['id' => $id]);

        return $statement->rowCount() === 1;
    }

    public function delete(string $type, int $id): bool
    {
        $table = self::TABLES[$type];
        $statement = $this->pdo->prepare("DELETE FROM $table WHERE id = :id AND deleted_at IS NOT NULL");
        $statement->execute(['id' => $id]);

        return $statement->rowCount() === 1;
    }
}
