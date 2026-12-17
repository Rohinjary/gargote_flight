<?php
declare(strict_types=1);

class AuditLog
{
    public const ATTRIBUTES = 'log.id, log.actor_id, log.action, log.target_type, log.target_id,
        log.old_role, log.new_role';

    public const ACTIONS = [
        'connexion_echouee' => 'Connexion échouée',
        'archivage' => 'Archivage',
        'restauration' => 'Restauration',
        'suppression_definitive' => 'Suppression définitive',
        'changement_role' => 'Changement de rôle',
    ];

    private const PER_PAGE = 10;

    public function __construct(private PDO $pdo)
    {
    }

    public function logFailedLogin(?int $userId): void
    {
        $statement = $this->pdo->prepare(
            "INSERT INTO audit_logs (action, target_type, target_id)
             VALUES ('connexion_echouee', 'utilisateur', :target_id)"
        );
        $statement->execute(['target_id' => $userId]);
    }

    public function paginate(string $action, ?int $userId, string $date, int $page): array
    {
        $conditions = [];
        $params = [];

        if ($action !== '') {
            $conditions[] = 'log.action = :action';
            $params['action'] = $action;
        }

        if ($userId !== null) {
            $conditions[] = "(log.actor_id = :user_id
                OR (log.target_type = 'utilisateur' AND log.target_id = :user_id))";
            $params['user_id'] = $userId;
        }

        if ($date !== '') {
            $conditions[] = "date(log.created_at, '+3 hours') = :date";
            $params['date'] = $date;
        }

        $where = $conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions);
        $count = $this->pdo->prepare("SELECT COUNT(*) FROM audit_logs AS log $where");
        $count->execute($params);

        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max(1, $page), $pages);

        $statement = $this->pdo->prepare(
            "SELECT " . self::ATTRIBUTES . ",
                    datetime(log.created_at, '+3 hours') AS local_time,
                    actor.prenom || ' ' || actor.nom AS actor_name
             FROM audit_logs AS log
             LEFT JOIN users AS actor ON actor.id = log.actor_id
             $where
             ORDER BY log.created_at DESC, log.id DESC
             LIMIT :limit OFFSET :offset"
        );

        foreach ($params as $key => $value) {
            $statement->bindValue(':' . $key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }

        $statement->bindValue(':limit', self::PER_PAGE, PDO::PARAM_INT);
        $statement->bindValue(':offset', ($page - 1) * self::PER_PAGE, PDO::PARAM_INT);
        $statement->execute();

        return [
            'logs' => $statement->fetchAll(),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ];
    }
}
