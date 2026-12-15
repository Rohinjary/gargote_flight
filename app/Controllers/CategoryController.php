<?php
declare(strict_types=1);

class CategoryController
{
    private const FORM_SESSION_KEY = 'category_create_form';

    public static function index(): void
    {
        if (!Garde::verifier(['user', 'manager'])) {
            Flight::halt(403, 'Vous n’avez pas accès à la liste des catégories.');
            return;
        }

        $form = $_SESSION[self::FORM_SESSION_KEY] ?? [];
        unset($_SESSION[self::FORM_SESSION_KEY]);

        page('categories/index', [
            'categories' => (new Category(Flight::db()))->all(),
            'values' => $form['values'] ?? [],
            'errors' => $form['errors'] ?? [],
        ], 'Catégories');
    }

    public static function create(): void
    {
        if (!Garde::verifier(['manager'])) {
            Flight::halt(403, 'Seul un gestionnaire peut créer une catégorie.');
            return;
        }

        if (!self::hasValidCsrf()) {
            Flight::halt(403, 'Rechargez le formulaire, puis réessayez.');
            return;
        }

        $result = self::validateForm();
        $repository = new Category(Flight::db());

        if ($result['errors'] === [] && $repository->nameExists($result['values']['name'])) {
            $result['errors']['name'] = 'Une catégorie porte déjà ce nom.';
        }

        if ($result['errors'] !== []) {
            $_SESSION[self::FORM_SESSION_KEY] = $result;
            Flash::add('error', 'Corrigez les champs signalés pour ajouter la catégorie.');
            Flight::redirect(url('/categories'), 303);
            return;
        }

        $repository->create($result['values']['name']);
        Flash::add('success', 'La catégorie a été ajoutée.');
        Flight::redirect(url('/categories'), 303);
    }

    public static function edit(string $id): void
    {
        if (!Garde::verifier(['manager'])) {
            Flight::halt(403, 'Seul un gestionnaire peut modifier une catégorie.');
            return;
        }

        $repository = new Category(Flight::db());
        $category = self::findActiveCategory($repository, $id);

        if ($category === null) {
            return;
        }

        $formKey = self::editFormKey((int) $category['id']);
        $form = $_SESSION[$formKey] ?? [];
        unset($_SESSION[$formKey]);

        page('categories/edit', [
            'category' => $category,
            'values' => $form['values'] ?? $category,
            'errors' => $form['errors'] ?? [],
        ], 'Modifier la catégorie', [
            ['label' => 'Catégories', 'url' => '/categories'],
            ['label' => 'Modifier la catégorie'],
        ]);
    }

    public static function update(string $id): void
    {
        if (!Garde::verifier(['manager'])) {
            Flight::halt(403, 'Seul un gestionnaire peut modifier une catégorie.');
            return;
        }

        if (!self::hasValidCsrf()) {
            Flight::halt(403, 'Rechargez le formulaire, puis réessayez.');
            return;
        }

        $repository = new Category(Flight::db());
        $category = self::findActiveCategory($repository, $id);

        if ($category === null) {
            return;
        }

        $categoryId = (int) $category['id'];
        $formKey = self::editFormKey($categoryId);
        $result = self::validateForm();

        if ($result['errors'] === [] && $repository->nameExists($result['values']['name'], $categoryId)) {
            $result['errors']['name'] = 'Une catégorie porte déjà ce nom.';
        }

        if ($result['errors'] !== []) {
            $_SESSION[$formKey] = $result;
            Flash::add('error', 'Corrigez les champs signalés.');
            Flight::redirect(url('/categories/' . $categoryId . '/modifier'), 303);
            return;
        }

        if (!$repository->update($categoryId, $result['values']['name'])) {
            Flight::halt(409, 'Cette catégorie ne peut plus être modifiée.');
            return;
        }

        unset($_SESSION[$formKey]);
        Flash::add('success', 'La catégorie a été mise à jour.');
        Flight::redirect(url('/categories'), 303);
    }

    public static function confirmArchive(string $id): void
    {
        if (!Garde::verifier(['manager'])) {
            Flight::halt(403, 'Seul un gestionnaire peut archiver une catégorie.');
            return;
        }

        $repository = new Category(Flight::db());
        $category = self::findActiveCategory($repository, $id);

        if ($category !== null) {
            page('categories/archive', [
                'category' => $category,
                'activeProducts' => $repository->activeProductCount((int) $category['id']),
            ], 'Archiver la catégorie', [
                ['label' => 'Catégories', 'url' => '/categories'],
                ['label' => 'Archiver la catégorie'],
            ]);
        }
    }

    public static function archive(string $id): void
    {
        if (!Garde::verifier(['manager'])) {
            Flight::halt(403, 'Seul un gestionnaire peut archiver une catégorie.');
            return;
        }

        if (!self::hasValidCsrf()) {
            Flight::halt(403, 'Rechargez la page de confirmation, puis réessayez.');
            return;
        }

        $repository = new Category(Flight::db());
        $category = self::findActiveCategory($repository, $id);

        if ($category === null) {
            return;
        }

        $categoryId = (int) $category['id'];

        if (!$repository->archive($categoryId)) {
            if ($repository->activeProductCount($categoryId) > 0) {
                Flight::halt(409, 'Cette catégorie ne peut pas être archivée tant qu’elle contient des produits actifs.');
                return;
            }

            Flight::halt(409, 'Cette catégorie ne peut plus être archivée.');
            return;
        }

        Flash::add('success', 'La catégorie a été archivée.');
        Flight::redirect(url('/categories'), 303);
    }

    private static function validateForm(): array
    {
        $name = Flight::request()->data->name;
        $result = self::validate(is_string($name) ? $name : '');

        if (is_array($name)) {
            $result['errors']['name'] = 'Saisissez un seul nom de catégorie.';
        }

        return $result;
    }

    private static function hasValidCsrf(): bool
    {
        $token = Flight::request()->data->_csrf_token;

        return Csrf::isValid(is_string($token) ? $token : null);
    }

    private static function findActiveCategory(Category $repository, string $id): ?array
    {
        $categoryId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $category = $categoryId === false ? null : $repository->findById($categoryId);

        if ($category === null) {
            Flight::halt(404, 'Catégorie introuvable.');
            return null;
        }

        if ($category['deleted_at'] !== null) {
            Flight::halt(409, 'Cette catégorie est déjà archivée.');
            return null;
        }

        return $category;
    }

    private static function editFormKey(int $id): string
    {
        return 'category_edit_form_' . $id;
    }


    private static function validate(string $name): array
        {
            $value = trim($name);
            $errors = [];
    
            if ($value === '') {
                $errors['name'] = 'Saisissez le nom de la catégorie.';
            }
    
            return [
                'values' => ['name' => $value],
                'errors' => $errors,
            ];
        }
}
