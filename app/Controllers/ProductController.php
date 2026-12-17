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

        $repository = new Product(Flight::db());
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

        $repository = new Product(Flight::db());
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

        $repository = new Product(Flight::db());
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

        $repository = new Product(Flight::db());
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

        $repository = new Product(Flight::db());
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

        $repository = new Product(Flight::db());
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

        return self::validate(
            $data->name,
            $data->description,
            $data->price,
            $data->category_id,
            $data->available,
            $data->stock_quantity
        );
    }

    private static function validateCategory(array &$result, Product $repository): void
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

    private static function findProduct(Product $repository, string $id): ?array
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


    private static function validate(
            mixed $name,
            mixed $description,
            mixed $price,
            mixed $categoryId,
            mixed $available,
            mixed $stockQuantity = null
        ): array {
            $errors = [];
            $normalizedName = is_string($name) ? trim($name) : '';
            $normalizedDescription = is_string($description) ? trim($description) : '';
            $normalizedPrice = self::positiveInteger($price);
            $normalizedCategoryId = self::positiveInteger($categoryId);
            $normalizedAvailability = is_string($available) && in_array($available, ['0', '1'], true)
                ? (int) $available
                : null;
    
            if ($normalizedName === '') {
                $errors['name'] = 'Saisissez le nom du produit.';
            }
    
            if (!is_string($description)) {
                $errors['description'] = 'Saisissez une description valide.';
            }
    
            if ($normalizedPrice === null) {
                $errors['price'] = 'Saisissez un prix entier strictement positif.';
            }
    
            if ($normalizedCategoryId === null) {
                $errors['category_id'] = 'Sélectionnez une catégorie valide.';
            }
    
            if ($normalizedAvailability === null) {
                $errors['available'] = 'Sélectionnez la disponibilité du produit.';
            }
    
            $stockValue = is_string($stockQuantity) ? trim($stockQuantity) : $stockQuantity;
            $isEmptyStock = $stockValue === '' || $stockValue === null;
            $normalizedStock = in_array($stockValue, ['0', 0], true)
                ? 0
                : self::positiveInteger($stockValue);
    
            if (!$isEmptyStock && $normalizedStock === null) {
                $errors['stock_quantity'] = 'Saisissez un nombre entier positif ou nul.';
            }
    
            return [
                'values' => [
                    'name' => $normalizedName,
                    'description' => $normalizedDescription,
                    'price' => $normalizedPrice,
                    'category_id' => $normalizedCategoryId,
                    'available' => $normalizedAvailability,
                    'stock_quantity' => $normalizedStock,
                ],
                'errors' => $errors,
            ];
        }
    
        private static function positiveInteger(mixed $value): ?int
        {
            if (!is_string($value) && !is_int($value)) {
                return null;
            }
    
            $digits = (string) $value;
            if (!preg_match('/\A[0-9]+\z/', $digits)) {
                return null;
            }
    
            $normalized = ltrim($digits, '0');
            if ($normalized === '' || strlen($normalized) > strlen((string) PHP_INT_MAX)) {
                return null;
            }
    
            $integer = filter_var($normalized, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    
            return $integer === false ? null : $integer;
        }
}
