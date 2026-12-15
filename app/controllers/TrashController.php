<?php
declare(strict_types=1);

class TrashController
{
    public static function index(): void
    {
        if (!Garde::verifier(['manager', 'admin'])) {
            Flight::halt(403, 'Vous n’avez pas accès à la corbeille.');
            return;
        }

        $repository = new TrashRepository(Flight::db());
        page('corbeille/index', [
            'items' => $repository->archived(),
            'types' => TrashRepository::TYPES,
            'canDelete' => Auth::isAdmin(),
        ], 'Corbeille');
    }

    public static function restore(string $type, string $id): void
    {
        if (!self::canSubmit('manager')) {
            return;
        }

        $itemId = self::itemId($type, $id);
        if ($itemId === null) {
            return;
        }

        $repository = new TrashRepository(Flight::db());
        if ($repository->restore($type, $itemId)) {
            Flash::add('success', 'Élément restauré. Ses données liées ont été conservées.');
        } else {
            $message = match ($type) {
                'produit' => 'Restauration impossible. Vérifiez que le produit est archivé et que sa catégorie est active.',
                'commande' => 'Restauration impossible. Vérifiez que la commande est archivée et que son client est actif.',
                default => 'Cet élément ne figure plus dans la corbeille.',
            };
            Flash::add('warning', $message);
        }

        Flight::redirect(url('/corbeille'), 303);
    }

    public static function confirmDelete(string $type, string $id): void
    {
        if (!Garde::verifier(['admin'])) {
            Flight::halt(403, 'Seul un administrateur peut supprimer définitivement un élément.');
            return;
        }

        $itemId = self::itemId($type, $id);
        if ($itemId === null) {
            return;
        }

        $repository = new TrashRepository(Flight::db());
        $item = $repository->findArchived($type, $itemId);

        if ($item === null) {
            Flight::halt(404, 'Élément archivé introuvable.');
            return;
        }

        page('corbeille/delete', ['item' => $item, 'type' => $type], 'Supprimer définitivement', [
            ['label' => 'Corbeille', 'url' => '/corbeille'],
            ['label' => 'Supprimer définitivement'],
        ]);
    }

    public static function delete(string $type, string $id): void
    {
        if (!self::canSubmit('admin')) {
            return;
        }

        $itemId = self::itemId($type, $id);
        if ($itemId === null) {
            return;
        }

        $repository = new TrashRepository(Flight::db());

        try {
            if ($repository->delete($type, $itemId)) {
                Flash::add('success', 'Élément supprimé définitivement.');
            } else {
                Flash::add('warning', 'Cet élément ne figure plus dans la corbeille.');
            }
        } catch (PDOException $error) {
            if ($error->getCode() !== '23000'
                || !str_contains($error->errorInfo[2] ?? '', 'FOREIGN KEY constraint failed')) {
                throw $error;
            }

            Flash::add('warning', 'Suppression impossible. Cet élément est encore lié à d’autres données.');
        }

        Flight::redirect(url('/corbeille'), 303);
    }

    private static function canSubmit(string $role): bool
    {
        if (!Garde::verifier([$role])) {
            Flight::halt(403, 'Vous n’avez pas le droit d’effectuer cette action.');
            return false;
        }

        $token = Flight::request()->data->_csrf_token;
        if (!Csrf::isValid(is_string($token) ? $token : null)) {
            Flight::halt(403, 'Rechargez le formulaire, puis réessayez.');
            return false;
        }

        return true;
    }

    private static function itemId(string $type, string $id): ?int
    {
        $itemId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if (!isset(TrashRepository::TYPES[$type]) || $itemId === false) {
            Flight::halt(404, 'Élément archivé introuvable.');
            return null;
        }

        return $itemId;
    }
}
