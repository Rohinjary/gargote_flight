<?php
declare(strict_types=1);

class UserRepository {
    public function __construct(private PDO $pdo){
    }

    public function emailExists(string $email): bool{
        $statement = $this->pdo->prepare(
            'SELECT 1 FROM users WHERE email = :email LIMIT 1'
        );
        $statement->execute(['email' => $email]);

        return $statement->fetchColumn() !== false;
    }

    public function create(string $nom,string $prenom,string $email,string $passwordHash,string $telephone): bool {
        $statement = $this->pdo->prepare(
            "INSERT INTO users (nom, prenom, email, password_hash, telephone, role, actif)
             VALUES (:nom, :prenom, :email, :password_hash, :telephone, 'user', 0)
             ON CONFLICT(email) DO NOTHING"
        );

        $statement->execute([
            'nom' => $nom,
            'prenom' => $prenom,
            'email' => $email,
            'password_hash' => $passwordHash,
            'telephone' => $telephone,
        ]);

        return $statement->rowCount() === 1;
    }

    public function findByEmail(string $email): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, nom, prenom, email, password_hash, role, actif
            FROM users WHERE email = :email LIMIT 1'
        );
        $statement->execute(['email' => $email]);

        $user = $statement->fetch();

        return $user === false ? null : $user;
    }

    public function findForSession(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, nom, prenom, email, role, actif
            FROM users WHERE id = :id'
        );
        $statement->execute(['id' => $id]);

        $user = $statement->fetch();

        return $user === false ? null : $user;
    }
}