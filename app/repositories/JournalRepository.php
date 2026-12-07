<?php
declare(strict_types=1);

class JournalRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function log(?int $userId, ?int $tacheId, string $action, ?string $details = null): void
    {
        $stmt = $this->db->prepare('
            INSERT INTO journal (user_id, tache_id, action, details)
            VALUES (:user_id, :tache_id, :action, :details)
        ');
        $stmt->execute([
            'user_id' => $userId,
            'tache_id' => $tacheId,
            'action' => $action,
            'details' => $details,
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function forTache(int $tacheId, int $userId): array
    {
        $stmt = $this->db->prepare('
            SELECT j.id, j.user_id, j.tache_id, j.action, j.details, j.created_at, u.prenom, u.nom
            FROM journal j
            INNER JOIN taches t ON t.id = j.tache_id
            LEFT JOIN users u ON u.id = j.user_id
            WHERE j.tache_id = :tache_id AND t.user_id = :user_id
            ORDER BY j.id DESC
        ');
        $stmt->execute([
            'tache_id' => $tacheId,
            'user_id' => $userId,
        ]);

        return $stmt->fetchAll();
    }
}