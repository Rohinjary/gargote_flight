<?php
declare(strict_types=1);

class UserPreferenceRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function findForUser(int $userId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT language, notifications_enabled
             FROM user_preferences
             WHERE user_id = :user_id'
        );
        $statement->execute(['user_id' => $userId]);
        $preference = $statement->fetch();

        return $preference === false ? null : $preference;
    }

    public function updateNotifications(int $userId, bool $enabled): bool
    {
        $statement = $this->pdo->prepare(
            'UPDATE user_preferences
             SET notifications_enabled = :enabled
             WHERE user_id = :user_id'
        );
        $statement->execute([
            'user_id' => $userId,
            'enabled' => $enabled ? 1 : 0,
        ]);

        return $statement->rowCount() === 1;
    }

    public function updateLanguage(int $userId, string $language): bool
    {
        if (!in_array($language, ['fr', 'mg'], true)) {
            return false;
        }
        $statement = $this->pdo->prepare(
            'UPDATE user_preferences SET language = :language WHERE user_id = :user_id'
        );
        $statement->execute(['language' => $language, 'user_id' => $userId]);
        if ($statement->rowCount() === 1) {
            return true;
        }
        $preference = $this->findForUser($userId);
        return $preference !== null && $preference['language'] === $language;
    }
}
