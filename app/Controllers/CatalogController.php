<?php
declare(strict_types=1);

class CatalogController
{
    public static function root(): void
    {
        Flight::redirect(url('/connexion'), 302);
    }

    public static function index(): void
    {
        if (!Garde::verifier(['user', 'manager'])) {
            Flight::halt(403, 'Le catalogue est réservé aux employés et aux gestionnaires.');
            return;
        }

        $query = Flight::request()->query;
        $search = is_string($query->q) ? trim($query->q) : '';
        $categoryValue = is_string($query->categorie) ? $query->categorie : '';
        $categoryId = $categoryValue === ''
            ? null
            : filter_var($categoryValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($categoryId === false) {
            $categoryId = null;
        }

        $availability = in_array($query->disponibilite, ['tous', 'disponibles', 'indisponibles'], true)
            ? $query->disponibilite
            : 'disponibles';
        $sort = in_array($query->tri, ['categorie', 'nom', 'prix'], true)
            ? $query->tri
            : 'categorie';
        $direction = $query->sens === 'desc' ? 'desc' : 'asc';
        $requestedPage = is_string($query->page)
            ? filter_var($query->page, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
            : false;

        $repository = new Catalog(Flight::db());
        $result = $repository->paginate(
            $search,
            $categoryId,
            $availability,
            $sort,
            $direction,
            $requestedPage === false ? 1 : $requestedPage
        );

        page('catalog', $result + [
            'categories' => $repository->categories(),
            'filters' => [
                'q' => $search,
                'categorie' => $categoryId === null ? '' : (string) $categoryId,
                'disponibilite' => $availability,
                'tri' => $sort,
                'sens' => $direction,
            ],
        ], 'Menu du jour');
    }

    public static function show(string $id): void
    {
        if (!Garde::verifier(['user', 'manager'])) {
            Flight::halt(403, 'Le catalogue est réservé aux employés et aux gestionnaires.');
            return;
        }

        $productId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $product = $productId === false
            ? null
            : (new Catalog(Flight::db()))->findProduct($productId);

        if ($product === null) {
            Flight::halt(404, 'Produit introuvable.');
            return;
        }

        page('catalog-show', ['product' => $product], $product['name'], [
            ['label' => 'Catalogue', 'url' => '/catalogue'],
            ['label' => $product['name']],
        ]);
    }
}
