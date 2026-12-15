<?php
declare(strict_types=1);

class ProductController
{
    private const FORM_SESSION_KEY = 'product_create_form';

    public static function index(): void
    {
        if (!Garde::verifier(['manager'])) {
            Flight::halt(403, 'Seul un gestionnaire peut gérer les produits.');
            return;
        }

        $form = $_SESSION[self::FORM_SESSION_KEY] ?? [];
        unset($_SESSION[self::FORM_SESSION_KEY]);

        $repository = new ProductRepository(Flight::db());
        $lowStock = Flight::request()->query->stock === 'bas';
        page('produits/index', [
            'lowStock' => $lowStock,
            'products' => $repository->all($lowStock),
            'categories' => $repository->categories(),
            'values' => $form['values'] ?? [],
            'errors' => $form['errors'] ?? [],
        ], 'Produits');
    }

    public static function create(): void
    {
        if (!Garde::verifier(['manager'])) {
            Flight::halt(403, 'Seul un gestionnaire peut créer un produit.');
            return;
        }

        if (!self::hasValidCsrf()) {
            Flight::halt(403, 'Rechargez le formulaire, puis réessayez.');
            return;
        }

        $repository = new ProductRepository(Flight::db());
        $result = self::validateForm();
        self::validateCategory($result, $repository);

        if ($result['errors'] !== []) {
            $_SESSION[self::FORM_SESSION_KEY] = $result;
            Flash::add('error', 'Corrigez les champs signalés pour ajouter le produit.');
            Flight::redirect(url('/produits'), 303);
            return;
        }

        $values = $result['values'];
        $repository->create(
            $values['category_id'],
            $values['name'],
            $values['description'] === '' ? null : $values['description'],
            $values['price'],
            $values['available'],
            $values['stock_quantity']
        );

        Flash::add('success', 'Le produit a été ajouté.');
        Flight::redirect(url('/produits'), 303);
    }

    public static function edit(string $id): void
    {
        if (!Garde::verifier(['manager'])) {
            Flight::halt(403, 'Seul un gestionnaire peut modifier un produit.');
            return;
        }

        $repository = new ProductRepository(Flight::db());
        $product = self::findProduct($repository, $id);

        if ($product === null) {
            return;
        }

        $formKey = self::editFormKey((int) $product['id']);
        $form = $_SESSION[$formKey] ?? [];
        unset($_SESSION[$formKey]);

        page('produits/edit', [
            'product' => $product,
            'categories' => $repository->categories(),
            'values' => $form['values'] ?? $product,
            'errors' => $form['errors'] ?? [],
        ], 'Modifier le produit', [
            ['label' => 'Produits', 'url' => '/produits'],
            ['label' => 'Modifier le produit'],
        ]);
    }

    public static function update(string $id): void
    {
        if (!Garde::verifier(['manager'])) {
            Flight::halt(403, 'Seul un gestionnaire peut modifier un produit.');
            return;
        }

        if (!self::hasValidCsrf()) {
            Flight::halt(403, 'Rechargez le formulaire, puis réessayez.');
            return;
        }

        $repository = new ProductRepository(Flight::db());
        $product = self::findProduct($repository, $id);

        if ($product === null) {
            return;
        }

        $productId = (int) $product['id'];
        $formKey = self::editFormKey($productId);
        $result = self::validateForm();
        self::validateCategory($result, $repository);

        if ($result['errors'] !== []) {
            $_SESSION[$formKey] = $result;
            Flash::add('error', 'Corrigez les champs signalés.');
            Flight::redirect(url('/produits/' . $productId . '/modifier'), 303);
            return;
        }

        $values = $result['values'];
        if (!$repository->update(
            $productId,
            $values['category_id'],
            $values['name'],
            $values['description'] === '' ? null : $values['description'],
            $values['price'],
            $values['available'],
            $values['stock_quantity']
        )) {
            Flight::halt(409, 'Ce produit ne peut plus être modifié.');
            return;
        }

        unset($_SESSION[$formKey]);
        Flash::add('success', 'Le produit a été mis à jour.');
        Flight::redirect(url('/produits'), 303);
    }

    public static function confirmArchive(string $id): void
    {
        if (!Garde::verifier(['manager'])) {
            Flight::halt(403, 'Seul un gestionnaire peut archiver un produit.');
            return;
        }

        $repository = new ProductRepository(Flight::db());
        $product = self::findProduct($repository, $id);

        if ($product !== null) {
            page('produits/archive', ['product' => $product], 'Archiver le produit', [
                ['label' => 'Produits', 'url' => '/produits'],
                ['label' => 'Archiver le produit'],
            ]);
        }
    }

    public static function archive(string $id): void
    {
        if (!Garde::verifier(['manager'])) {
            Flight::halt(403, 'Seul un gestionnaire peut archiver un produit.');
            return;
        }

        if (!self::hasValidCsrf()) {
            Flight::halt(403, 'Rechargez la page de confirmation, puis réessayez.');
            return;
        }

        $repository = new ProductRepository(Flight::db());
        $product = self::findProduct($repository, $id);

        if ($product === null) {
            return;
        }

        if (!$repository->archive((int) $product['id'])) {
            Flight::halt(409, 'Ce produit ne peut plus être archivé.');
            return;
        }

        unset($_SESSION[self::editFormKey((int) $product['id'])]);
        Flash::add('success', 'Le produit a été archivé. Son historique de commandes est conservé.');
        Flight::redirect(url('/produits'), 303);
    }

    private static function validateForm(): array
    {
        $data = Flight::request()->data;

        return ProductValidator::validate(
            $data->name,
            $data->description,
            $data->price,
            $data->category_id,
            $data->available,
            $data->stock_quantity
        );
    }

    private static function validateCategory(array &$result, ProductRepository $repository): void
    {
        $categoryId = $result['values']['category_id'];

        if (
            !isset($result['errors']['category_id'])
            && !$repository->categoryIsActive($categoryId)
        ) {
            $result['errors']['category_id'] = 'La catégorie sélectionnée est absente ou archivée.';
        }
    }

    private static function hasValidCsrf(): bool
    {
        $token = Flight::request()->data->_csrf_token;

        return Csrf::isValid(is_string($token) ? $token : null);
    }

    private static function findProduct(ProductRepository $repository, string $id): ?array
    {
        $productId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $product = $productId === false ? null : $repository->findById($productId);

        if ($product === null) {
            Flight::halt(404, 'Produit introuvable.');
            return null;
        }

        return $product;
    }

    private static function editFormKey(int $id): string
    {
        return 'product_edit_form_' . $id;
    }
}
