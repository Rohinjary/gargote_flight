<?php
declare(strict_types=1);

class UserService
{
    public function __construct(private UserRepository $repo)
    {
    }

    public function register(array $values, string $plainPassword): bool
    {
        $hash = password_hash($plainPassword, PASSWORD_DEFAULT);

        return $this->repo->create(
            $values['nom'],
            $values['prenom'],
            $values['email'],
            $hash,
            $values['telephone']
        );
    }
}