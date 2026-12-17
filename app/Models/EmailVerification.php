<?php
declare(strict_types=1);

class EmailVerification
{
    private const TOKEN_ATTRIBUTES = 'user_id, current_email, target_email, token_hash, expires_at, sent_at';

    public function __construct(private PDO $pdo)
    {
    }

    public function save(
        int $userId,
        string $currentEmail,
        string $targetEmail,
        string $tokenHash,
        int $now
    ): bool {
        $statement = $this->pdo->prepare(
            'INSERT INTO email_verifications
                (' . self::TOKEN_ATTRIBUTES . ')
             SELECT id, email, :target_email, :token_hash, :expires_at, :sent_at
             FROM users
             WHERE id = :id AND email = :current_email
               AND (
                   (email = :target_email AND email_verified_at IS NULL)
                   OR (email <> :target_email AND email_verified_at IS NOT NULL AND actif = 1)
               )
             ON CONFLICT(user_id) DO UPDATE SET
                 current_email = excluded.current_email,
                 target_email = excluded.target_email,
                 token_hash = excluded.token_hash,
                 expires_at = excluded.expires_at,
                 sent_at = excluded.sent_at
             WHERE email_verifications.sent_at <= :cooldown'
        );

        $statement->execute([
            'id' => $userId,
            'current_email' => $currentEmail,
            'target_email' => $targetEmail,
            'token_hash' => $tokenHash,
            'expires_at' => $now + 3600,
            'sent_at' => $now,
            'cooldown' => $now - 60,
        ]);

        return $statement->rowCount() === 1;
    }

    public function confirm(string $tokenHash, int $now): bool
    {
        $this->pdo->beginTransaction();

        try {
            $statement = $this->pdo->prepare(
                'UPDATE users
                 SET email = (
                     SELECT target_email FROM email_verifications
                     WHERE email_verifications.user_id = users.id
                 ),
                 email_verified_at = CURRENT_TIMESTAMP
                 WHERE EXISTS (
                     SELECT 1
                     FROM email_verifications AS verification
                     WHERE verification.user_id = users.id
                       AND verification.token_hash = :token_hash
                       AND verification.expires_at > :now
                       AND verification.current_email = users.email
                       AND NOT EXISTS (
                           SELECT 1 FROM users AS other
                           WHERE other.email = verification.target_email
                             AND other.id <> users.id
                       )
                 )'
            );
            $statement->execute(['token_hash' => $tokenHash, 'now' => $now]);

            if ($statement->rowCount() !== 1) {
                $this->pdo->rollBack();
                return false;
            }

            // Après confirmation, les anciens liens de récupération du compte expirent.
            $invalidate = $this->pdo->prepare(
                'UPDATE password_resets SET used_at = :now
                 WHERE used_at IS NULL AND user_id = (
                     SELECT user_id FROM email_verifications WHERE token_hash = :token_hash
                 )'
            );
            $invalidate->execute(['now' => $now, 'token_hash' => $tokenHash]);

            $delete = $this->pdo->prepare(
                'DELETE FROM email_verifications WHERE token_hash = :token_hash'
            );
            $delete->execute(['token_hash' => $tokenHash]);

            $this->pdo->commit();
            return true;
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $error;
        }
    }
}
