<?php
declare(strict_types=1);

function initAuditLog(PDO $pdo): void
{
    $pdo->sqliteCreateFunction('gargote_audit_actor', static fn (): ?int => Auth::id(), 0);

    $installed = $pdo->query(
        "SELECT COUNT(*) FROM sqlite_master
         WHERE type = 'trigger'
           AND name IN ('audit_orders_restore', 'order_status_history_update')"
    )->fetchColumn();

    if ((int) $installed === 2) {
        return;
    }

    $entities = [
        'customers' => 'client',
        'categories' => 'categorie',
        'products' => 'produit',
        'orders' => 'commande',
        'users' => 'utilisateur',
    ];

    $pdo->beginTransaction();

    try {
        $schema = $pdo->query(
            "SELECT sql FROM sqlite_master WHERE type = 'table' AND name = 'audit_logs'"
        )->fetchColumn();
        $migrateAudit = is_string($schema) && !str_contains($schema, "'restauration'");

        if ($migrateAudit) {
            // SQLite ne permet pas de modifier la contrainte CHECK en place.
            foreach ($entities as $table => $type) {
                $pdo->exec("DROP TRIGGER IF EXISTS audit_{$table}_archive");
                $pdo->exec("DROP TRIGGER IF EXISTS audit_{$table}_delete");
            }
            $pdo->exec('DROP TRIGGER IF EXISTS audit_users_role_update');
            $pdo->exec('ALTER TABLE audit_logs RENAME TO audit_logs_previous');
        }

        $pdo->exec(file_get_contents(__DIR__ . '/audit_log.sql'));

        if ($migrateAudit) {
            $pdo->exec(
                'INSERT INTO audit_logs (id, actor_id, action, target_type, target_id, old_role, new_role, created_at)
                 SELECT id, actor_id, action, target_type, target_id, old_role, new_role, created_at
                 FROM audit_logs_previous'
            );
            $pdo->exec('DROP TABLE audit_logs_previous');
            $pdo->exec(file_get_contents(__DIR__ . '/audit_log.sql'));
        }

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

        foreach ($entities as $table => $type) {
            if ($table === 'users') {
                continue;
            }

            $pdo->exec(
                "CREATE TRIGGER IF NOT EXISTS audit_{$table}_restore
                 AFTER UPDATE OF deleted_at ON $table
                 WHEN OLD.deleted_at IS NOT NULL AND NEW.deleted_at IS NULL
                 BEGIN
                     INSERT INTO audit_logs (actor_id, action, target_type, target_id)
                     VALUES (gargote_audit_actor(), 'restauration', '$type', NEW.id);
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
