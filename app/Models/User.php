<?php
declare(strict_types=1);

class User {
    public const ATTRIBUTES = 'id, nom, prenom, email, role, actif, telephone, par_page, email_verified_at';
    private const LOGIN_ATTRIBUTES = 'id, nom, prenom, email, password_hash, role, actif, email_verified_at';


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
            'SELECT ' . self::LOGIN_ATTRIBUTES . '
            FROM users WHERE email = :email LIMIT 1'
        );
        $statement->execute(['email' => $email]);

        $user = $statement->fetch();

        return $user === false ? null : $user;
    }

    public function findForSession(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT ' . self::ATTRIBUTES . '
            FROM users WHERE id = :id'
        );
        $statement->execute(['id' => $id]);

        $user = $statement->fetch();

        return $user === false ? null : $user;
    }

    public function findForAdmin(string $search, string $role, ?int $active): array
    {
        $conditions = [];
        $params = [];

        if ($search !== '') {
            $conditions[] = "instr(lower(nom || ' ' || prenom || ' ' || email), lower(:search)) > 0";
            $params['search'] = $search;
        }

        if ($role !== '') {
            $conditions[] = 'role = :role';
            $params['role'] = $role;
        }

        if ($active !== null) {
            $conditions[] = 'actif = :active';
            $params['active'] = $active;
        }

        $where = $conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions);

        $statement = $this->pdo->prepare(
            "SELECT id, nom, prenom, email, role, actif
            FROM users
            $where
            ORDER BY nom COLLATE NOCASE, prenom COLLATE NOCASE, id"
        );
        $statement->execute($params);

        return $statement->fetchAll();
    }

    public function updateAccess(int $id, int $actorId, ?string $role, ?int $active): bool
    {
        $statement = $this->pdo->prepare(
            "UPDATE users
            SET role = COALESCE(:role, role),
                actif = COALESCE(:active, actif)
            WHERE id = :id
            AND EXISTS (
                SELECT 1 FROM users AS actor
                WHERE actor.id = :actor_id AND actor.role = 'admin' AND actor.actif = 1
                    AND actor.email_verified_at IS NOT NULL
            )
            AND (id <> :actor_id OR COALESCE(:active, actif) = 1)
            AND (
                role <> 'admin'
                OR actif = 0
                OR email_verified_at IS NULL
                OR (COALESCE(:role, role) = 'admin' AND COALESCE(:active, actif) = 1)
                OR EXISTS (
                    SELECT 1 FROM users AS other_admin
                    WHERE other_admin.role = 'admin'
                        AND other_admin.actif = 1
                        AND other_admin.email_verified_at IS NOT NULL
                        AND other_admin.id <> :id
                )
            )"
        );

        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->bindValue(':actor_id', $actorId, PDO::PARAM_INT);
        $statement->bindValue(':role', $role, $role === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':active', $active, $active === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount() === 1;
    }

    public function updateProfile(
        int $id,
        string $nom,
        string $prenom,
        ?string $telephone,
        int $parPage
    ): void {
        $statement = $this->pdo->prepare(
            'UPDATE users
            SET nom = :nom, prenom = :prenom, telephone = :telephone, par_page = :par_page
            WHERE id = :id AND actif = 1'
        );
        $statement->execute([
            'id' => $id,
            'nom' => $nom,
            'prenom' => $prenom,
            'telephone' => $telephone,
            'par_page' => $parPage,
        ]);
    }

    public function findPasswordHash(int $id): ?string
    {
        $statement = $this->pdo->prepare(
            'SELECT password_hash FROM users WHERE id = :id AND actif = 1'
        );
        $statement->execute(['id' => $id]);
        $hash = $statement->fetchColumn();

        return is_string($hash) ? $hash : null;
    }

    public function updatePassword(int $id, string $oldHash, string $newHash): bool
    {
        $statement = $this->pdo->prepare(
            'UPDATE users SET password_hash = :new_hash
            WHERE id = :id AND actif = 1 AND password_hash = :old_hash'
        );
        $statement->execute([
            'id' => $id,
            'old_hash' => $oldHash,
            'new_hash' => $newHash,
        ]);

        return $statement->rowCount() === 1;
    }
}
