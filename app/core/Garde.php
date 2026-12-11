<?php
declare(strict_types=1);

class Garde
{
    public static function verifier(array $roles = []): bool
    {
        $id = Auth::id();

        if ($id === null) {
            return false;
        }

        require_once __DIR__ . '/../repositories/UserRepository.php';

        $repository = new UserRepository(Flight::db());
        $user = $repository->findForSession($id);

        if ($user === null || (int) $user['actif'] !== 1 || $user['email_verified_at'] === null) {
            Auth::logout();
            return false;
        }

        Auth::refreshUser($user);

        return $roles === [] || in_array($user['role'], $roles, true);
    }
}
