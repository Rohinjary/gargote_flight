<?php
declare(strict_types=1);

class CatalogRepository
{
    private const PER_PAGE = 10;

    public function __construct(private PDO $pdo)
    {
    }

    public function categories(): array
    {
        return $this->pdo->query(
            'SELECT id, name
             FROM categories
             WHERE deleted_at IS NULL
             ORDER BY name COLLATE NOCASE'
        )->fetchAll();
    }

    public function paginate(
        string $search,
        ?int $categoryId,
        string $availability,
        string $sort,
        string $direction,
        int $page
    ): array {
        $conditions = [
            'products.deleted_at IS NULL',
            'categories.deleted_at IS NULL',
        ];
        $params = [];

        if ($search !== '') {
            $conditions[] = "(instr(lower(products.name), lower(:search_name)) > 0
                OR instr(lower(COALESCE(products.description, '')), lower(:search_description)) > 0)";
            $params['search_name'] = $search;
            $params['search_description'] = $search;
        }

        if ($categoryId !== null) {
            $conditions[] = 'products.category_id = :category_id';
            $params['category_id'] = $categoryId;
        }

        if ($availability === 'disponibles') {
            $conditions[] = 'products.available = 1';
        } elseif ($availability === 'indisponibles') {
            $conditions[] = 'products.available = 0';
        }

        $where = 'WHERE ' . implode(' AND ', $conditions);
        $from = 'FROM products JOIN categories ON categories.id = products.category_id';
        $count = $this->pdo->prepare("SELECT COUNT(*) $from $where");
        $count->execute($params);

        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max(1, $page), $pages);

        $sortColumns = [
            'nom' => 'products.name COLLATE NOCASE',
            'prix' => 'products.price',
            'categorie' => 'categories.name COLLATE NOCASE',
        ];
        $sortColumn = $sortColumns[$sort] ?? $sortColumns['categorie'];
        $order = $direction === 'desc' ? 'DESC' : 'ASC';

        $statement = $this->pdo->prepare(
            "SELECT products.id, products.name, products.description, products.price,
                    products.available, products.category_id, categories.name AS category
             $from
             $where
             ORDER BY $sortColumn $order, products.name COLLATE NOCASE ASC, products.id ASC
             LIMIT :limit OFFSET :offset"
        );

        foreach ($params as $key => $value) {
            $statement->bindValue(
                ':' . $key,
                $value,
                is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR
            );
        }

        $statement->bindValue(':limit', self::PER_PAGE, PDO::PARAM_INT);
        $statement->bindValue(':offset', ($page - 1) * self::PER_PAGE, PDO::PARAM_INT);
        $statement->execute();

        return [
            'products' => $statement->fetchAll(),
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
        ];
    }

    public function findProduct(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT products.id, products.name, products.description, products.price,
                    products.available, categories.name AS category
             FROM products
             JOIN categories ON categories.id = products.category_id
             WHERE products.id = :id
               AND products.deleted_at IS NULL
               AND categories.deleted_at IS NULL'
        );
        $statement->execute(['id' => $id]);
        $product = $statement->fetch();

        return $product === false ? null : $product;
    }
}
