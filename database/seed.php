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

        if ($hasIdempotencyKey && $hasIdempotencyIndex) {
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