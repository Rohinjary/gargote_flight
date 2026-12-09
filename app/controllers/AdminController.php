<?php
declare(strict_types=1);

class AdminController
{
    private const ROLES = [
        'user' => 'Employé',
        'manager' => 'Gestionnaire',
        'admin' => 'Administrateur',
    ];

    public static function index(): void
    {
        if (!Garde::verifier(['admin'])) {
            Flight::halt(403, 'Cette page est réservée aux administrateurs.');
            return;
        }

        $query = Flight::request()->query;
        $search = is_string($query->q) ? trim($query->q) : '';
        $role = is_string($query->role) && isset(self::ROLES[$query->role])
            ? $query->role
            : '';
        $status = in_array($query->actif, ['0', '1'], true) ? $query->actif : '';

        $repository = new UserRepository(Flight::db());

        page('admin/index', [
            'users' => $repository->findForAdmin($search, $role, $status === '' ? null : (int) $status),
            'roles' => self::ROLES,
            'filters' => ['q' => $search, 'role' => $role, 'actif' => $status],
        ], 'Utilisateurs');
    }

    public static function show(string $id): void
    {
        if (!Garde::verifier(['admin'])) {
            Flight::halt(403, 'Cette page est réservée aux administrateurs.');
            return;
        }

        $repository = new UserRepository(Flight::db());
        $user = self::findAccount($repository, $id);

        if ($user === null) {
            return;
        }

        page('admin/show', [
            'user' => $user,
            'roles' => self::ROLES,
            'isOwnAccount' => (int) $user['id'] === Auth::id(),
        ], 'Fiche utilisateur', [
            ['label' => 'Utilisateurs', 'url' => '/admin/utilisateurs'],
            ['label' => 'Fiche utilisateur'],
        ]);
    }

    public static function confirmDeactivate(string $id): void
    {
        if (!Garde::verifier(['admin'])) {
            Flight::halt(403, 'Cette page est réservée aux administrateurs.');
            return;
        }

        $repository = new UserRepository(Flight::db());
        $user = self::findAccount($repository, $id);

        if ($user === null) {
            return;
        }

        if ((int) $user['id'] === Auth::id()) {
            Flight::halt(403, 'Vous ne pouvez pas désactiver votre propre compte.');
            return;
        }

        page('admin/deactivate', ['user' => $user], 'Désactiver le compte', [
            ['label' => 'Utilisateurs', 'url' => '/admin/utilisateurs'],
            ['label' => $user['email'], 'url' => '/admin/utilisateurs/' . (int) $user['id']],
            ['label' => 'Désactiver'],
        ]);
    }

    public static function changeRole(string $id): void
    {
        self::updateAccess($id, null);
    }

    public static function activate(string $id): void
    {
        self::updateAccess($id, 1);
    }

    public static function deactivate(string $id): void
    {
        self::updateAccess($id, 0);
    }

    private static function updateAccess(string $id, ?int $active): void
    {
        if (!Garde::verifier(['admin'])) {
            Flight::halt(403, 'Vous n’avez pas le droit de modifier les accès.');
            return;
        }

        $data = Flight::request()->data;
        $token = $data->_csrf_token;

        if (!Csrf::isValid(is_string($token) ? $token : null)) {
            Flight::halt(403, 'Rechargez le formulaire, puis réessayez.');
            return;
        }

        $repository = new UserRepository(Flight::db());
        $user = self::findAccount($repository, $id);

        if ($user === null) {
            return;
        }

        $userId = (int) $user['id'];
        $actorId = Auth::id();
        $path = '/admin/utilisateurs/' . $userId;
        $role = null;

        if ($active === 0 && $userId === $actorId) {
            Flight::halt(403, 'Vous ne pouvez pas désactiver votre propre compte.');
            return;
        }

        if ($active === null) {
            $role = $data->role;

            if (!is_string($role) || !isset(self::ROLES[$role])) {
                Flash::add('error', 'Sélectionnez un rôle valide.');
                Flight::redirect(url($path), 303);
                return;
            }
        }

        if (!$repository->updateAccess($userId, $actorId, $role, $active)) {
            Flash::add('warning', 'Modification refusée. Vérifiez vos droits et assurez-vous qu’un administrateur reste actif.');
            Flight::redirect(url($path), 303);
            return;
        }

        Flash::add('success', 'Les accès du compte ont été mis à jour.');

        if ($userId === $actorId && $role !== null && $role !== 'admin') {
            Flight::redirect(url('/accueil'), 303);
            return;
        }

        Flight::redirect(url($path), 303);
    }

    private static function findAccount(UserRepository $repository, string $id): ?array
    {
        $userId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $user = $userId === false ? null : $repository->findForSession($userId);

        if ($user === null) {
            Flight::halt(404, 'Utilisateur introuvable.');
        }

        return $user;
    }
}