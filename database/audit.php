<?php
declare(strict_types=1);

function initAuditLog(PDO $pdo): void
{
    $pdo->sqliteCreateFunction('gargote_audit_actor', static fn (): ?int => Auth::id(), 0);

    // Ce trigger est créé en dernier, dans la même transaction que le reste du journal.
    $auditTriggersInstalled = $pdo->query(
        "SELECT 1 FROM sqlite_master WHERE type = 'trigger' AND name = 'audit_users_role_update'"
    )->fetchColumn() !== false;

    $entities = [
        'customers' => 'client',
        'categories' => 'categorie',
        'products' => 'produit',
        'orders' => 'commande',
        'users' => 'utilisateur',
    ];

    $pdo->beginTransaction();

    try {
        $pdo->exec(file_get_contents(__DIR__ . '/audit_log.sql'));

        if (!$auditTriggersInstalled) {
            foreach ($entities as $table => $type) {
                if ($table !== 'users') {
                    $pdo->exec(
                        "CREATE TRIGGER IF NOT EXISTS audit_{$table}_archive
                         AFTER UPDATE OF deleted_at ON $table
                         WHEN OLD.deleted_at IS NULL AND NEW.deleted_at IS NOT NULL
                         BEGIN
                             INSERT INTO audit_logs (actor_id, action, target_type, target_id)
                             VALUES (gargote_audit_actor(), 'archivage', '$type', NEW.id);
                         END"
                    );
                }

                $pdo->exec(
                    "CREATE TRIGGER IF NOT EXISTS audit_{$table}_delete
                     AFTER DELETE ON $table
                     BEGIN
                         INSERT INTO audit_logs (actor_id, action, target_type, target_id)
                         VALUES (gargote_audit_actor(), 'suppression_definitive', '$type', OLD.id);
                     END"
                );
            }

            $pdo->exec(
                "CREATE TRIGGER IF NOT EXISTS audit_users_role_update
                 AFTER UPDATE OF role ON users
                 WHEN OLD.role <> NEW.role
                 BEGIN
                     INSERT INTO audit_logs (actor_id, action, target_type, target_id, old_role, new_role)
                     VALUES (gargote_audit_actor(), 'changement_role', 'utilisateur', NEW.id, OLD.role, NEW.role);
                 END"
            );
        }

        $pdo->exec(file_get_contents(__DIR__ . '/order_status_triggers.sql'));

        $pdo->commit();
    } catch (Throwable $error) {
        $pdo->rollBack();
        throw $error;
    }
}
