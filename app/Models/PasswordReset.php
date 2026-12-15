<?php
declare(strict_types=1);

class PasswordReset
{
    private const TOKEN_ATTRIBUTES = 'user_id, token_hash, expires_at';
    private const REQUEST_ATTRIBUTES = 'email_key, requested_at';

    public const RESET_SUCCESS = 'success';
    public const RESET_INVALID_TOKEN = 'invalid_token';
    public const RESET_SAME_PASSWORD = 'same_password';

    public function __construct(private PDO $pdo)
    {
    }

    public function recordRequest(string $email, int $now): bool
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO password_reset_requests (' . self::REQUEST_ATTRIBUTES . ')
             SELECT :email_key, :requested_at
             WHERE (
                 SELECT COUNT(*)
                 FROM password_reset_requests
                 WHERE email_key = :email_key AND requested_at > :window_start
             ) < 3'
        );
        $statement->execute([
            'email_key' => hash('sha256', $email),
            'requested_at' => $now,
            'window_start' => $now - 3600,
        ]);

        return $statement->rowCount() === 1;
    }

    public function saveToken(int $userId, string $tokenHash, int $expiresAt): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO password_resets (' . self::TOKEN_ATTRIBUTES . ')
             VALUES (:user_id, :token_hash, :expires_at)'
        );
        $statement->execute([
            'user_id' => $userId,
            'token_hash' => $tokenHash,
            'expires_at' => $expiresAt,
        ]);
    }

    public function isUsable(string $tokenHash, int $now): bool
    {
        $statement = $this->pdo->prepare(
            'SELECT 1
             FROM password_resets AS reset
             JOIN users ON users.id = reset.user_id
             WHERE reset.token_hash = :token_hash
               AND reset.used_at IS NULL
               AND reset.expires_at > :now
               AND users.actif = 1'
        );
        $statement->execute(['token_hash' => $tokenHash, 'now' => $now]);

        return $statement->fetchColumn() !== false;
    }

    public function consume(string $tokenHash, string $password, int $now): string
    {
        $this->pdo->beginTransaction();

        try {
            $claim = $this->pdo->prepare(
                'UPDATE password_resets
                 SET used_at = :now
                 WHERE token_hash = :token_hash
                   AND used_at IS NULL
                   AND expires_at > :now
                   AND user_id IN (SELECT id FROM users WHERE actif = 1)'
            );
            $claim->execute(['token_hash' => $tokenHash, 'now' => $now]);

            if ($claim->rowCount() !== 1) {
                $this->pdo->rollBack();
                return self::RESET_INVALID_TOKEN;
            }

            $owner = $this->pdo->prepare(
                'SELECT users.id, users.password_hash
                 FROM password_resets
                 JOIN users ON users.id = password_resets.user_id
                 WHERE password_resets.token_hash = :token_hash'
            );
            $owner->execute(['token_hash' => $tokenHash]);
            $user = $owner->fetch(PDO::FETCH_ASSOC);
            $owner->closeCursor();

            if (password_verify($password, $user['password_hash'])) {
                $this->pdo->rollBack();
                return self::RESET_SAME_PASSWORD;
            }

            $userId = (int) $user['id'];
            $update = $this->pdo->prepare(
                'UPDATE users SET password_hash = :password_hash WHERE id = :id'
            );
            $update->execute([
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'id' => $userId,
            ]);

            $invalidate = $this->pdo->prepare(
                'UPDATE password_resets SET used_at = :now
                 WHERE user_id = :user_id AND used_at IS NULL'
            );
            $invalidate->execute(['now' => $now, 'user_id' => $userId]);

            $this->pdo->commit();
            return self::RESET_SUCCESS;
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $error;
        }
    }
}
