<?php

function initDatabase(string $dbPath): void
{
    // Ne rien faire si la base existe déjà
    if (is_file($dbPath)) {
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