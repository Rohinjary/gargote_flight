<?php

function initDatabase(string $dbPath): void
{
    if (is_file($dbPath)) {
        $pdo = new PDO('sqlite:' . $dbPath);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec('PRAGMA foreign_keys = ON');

        $columns = $pdo->query('PRAGMA table_info(orders)')->fetchAll(PDO::FETCH_ASSOC);
        $hasIdempotencyKey = false;
        foreach ($columns as $column) {
            if ($column['name'] === 'idempotency_key') {
                $hasIdempotencyKey = true;
                break;
            }
        }

        $indexes = $pdo->query('PRAGMA index_list(orders)')->fetchAll(PDO::FETCH_ASSOC);
        $hasIdempotencyIndex = false;
        foreach ($indexes as $index) {
            if ($index['name'] === 'idx_orders_idempotency_key') {
                $hasIdempotencyIndex = true;
                break;
            }
        }

        $userColumns = $pdo->query('PRAGMA table_info(users)')->fetchAll(PDO::FETCH_COLUMN, 1);
        $hasVerifiedAt = in_array('email_verified_at', $userColumns, true);
        $hasVerificationTable = (bool) $pdo->query(
            "SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'email_verifications'"
        )->fetchColumn();
        $hasOrderStatusHistory = (bool) $pdo->query(
            "SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'order_status_history'"
        )->fetchColumn();
        $hasUserPreferences = (bool) $pdo->query(
            "SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'user_preferences'"
        )->fetchColumn();
        $hasUserPreferencesTrigger = (bool) $pdo->query(
            "SELECT 1 FROM sqlite_master
             WHERE type = 'trigger' AND name = 'user_preferences_after_user_insert'"
        )->fetchColumn();

        $productColumns = $pdo->query('PRAGMA table_info(products)')->fetchAll(PDO::FETCH_COLUMN, 1);
        $hasStockQuantity = in_array('stock_quantity', $productColumns, true);

        if (
            $hasIdempotencyKey
            && $hasIdempotencyIndex
            && $hasVerifiedAt
            && $hasVerificationTable
            && $hasOrderStatusHistory
            && $hasUserPreferences
            && $hasUserPreferencesTrigger
            && $hasStockQuantity
        ) {
            return;
        }

        $pdo->beginTransaction();
        try {
            if (!$hasIdempotencyKey) {
                $pdo->exec('ALTER TABLE orders ADD COLUMN idempotency_key TEXT');
            }

            if (!$hasIdempotencyIndex) {
                $pdo->exec(
                    'CREATE UNIQUE INDEX idx_orders_idempotency_key
                     ON orders(idempotency_key)'
                );
            }

            if (!$hasVerifiedAt) {
                $pdo->exec('ALTER TABLE users ADD COLUMN email_verified_at TEXT');
                $pdo->exec(
                    "UPDATE users SET email_verified_at = CURRENT_TIMESTAMP
                     WHERE email IN ('user@gargote.test', 'manager@gargote.test', 'admin@gargote.test')"
                );
            }

            if (!$hasVerificationTable) {
                $pdo->exec(file_get_contents(__DIR__ . '/email_verification.sql'));
            }

            if (!$hasOrderStatusHistory) {
                $pdo->exec(file_get_contents(__DIR__ . '/order_status_history.sql'));
            }

            if (!$hasUserPreferences || !$hasUserPreferencesTrigger) {
                $pdo->exec(file_get_contents(__DIR__ . '/user_preferences.sql'));
            }
          
            if (!$hasStockQuantity) {
                $pdo->exec(
                    "ALTER TABLE products ADD COLUMN stock_quantity INTEGER
                     CHECK (stock_quantity IS NULL OR (typeof(stock_quantity) = 'integer' AND stock_quantity >= 0))"
                );
            }

            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $exception;
        }

        return;
    }

    // Créer le dossier de stockage si nécessaire
    $storageDir = dirname($dbPath);

    if (!is_dir($storageDir)) {
        mkdir($storageDir, 0775, true);
    }

    $pdo = null;

    try {
        $pdo = new PDO('sqlite:' . $dbPath);

        $pdo->setAttribute(
            PDO::ATTR_ERRMODE,
            PDO::ERRMODE_EXCEPTION
        );

        $pdo->exec('PRAGMA foreign_keys = ON');

        // Création des tables
        $pdo->exec(file_get_contents(__DIR__ . '/schema.sql'));
        $pdo->exec(file_get_contents(__DIR__ . '/audit_log.sql'));
        $pdo->exec(file_get_contents(__DIR__ . '/email_verification.sql'));
        $pdo->exec(file_get_contents(__DIR__ . '/password_reset.sql'));

        // Insertion des données
        $pdo->exec(file_get_contents(__DIR__ . '/seed.sql'));

    } catch (Throwable $e) {
        // Supprimer la base incomplète en cas d'erreur
        $pdo = null;

        if (is_file($dbPath)) {
            unlink($dbPath);
        }

        throw $e;
    }
}