<?php
declare(strict_types=1);

class UserPreference
{
    public const ATTRIBUTES = 'user_id, language, notifications_enabled';

    public function __construct(private PDO $pdo)
    {
    }

    public function findForUser(int $userId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT ' . self::ATTRIBUTES . '
             FROM user_preferences
             WHERE user_id = :user_id'
        );
        $statement->execute(['user_id' => $userId]);
        $preference = $statement->fetch();

        return $preference === false ? null : $preference;
    }

    public function updatePreferences(int $userId, string $language, bool $notificationsEnabled): bool
    {
        if (!in_array($language, ['fr', 'mg'], true)) {
            return false;
        }

        $statement = $this->pdo->prepare(
            'UPDATE user_preferences
             SET language = :language, notifications_enabled = :enabled
             WHERE user_id = :user_id'
        );
        $statement->execute([
            'language' => $language,
            'enabled' => $notificationsEnabled ? 1 : 0,
            'user_id' => $userId,
        ]);

        if ($statement->rowCount() === 1) {
            return true;
        }

        $preferences = $this->findForUser($userId);
        return $preferences !== null
            && $preferences['language'] === $language
            && (int) $preferences['notifications_enabled'] === (int) $notificationsEnabled;
    }

}
