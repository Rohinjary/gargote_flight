<?php
require_once __DIR__ . '/config.php';

$dbPath = defined('DB_PATH') ? DB_PATH : __DIR__ . '/../storage/database.sqlite';

Flight::register('db', 'PDO', [
    'sqlite:' . $dbPath,
    null, // Pas d'utilisateur pour SQLite
    null, // Pas de mot de passe pour SQLite
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
], function ($pdo) {
    // Active les contraintes de clés étrangères à chaque connexion
    $pdo->exec('PRAGMA foreign_keys = ON;');
});

Flight::set('flight.views.path', __DIR__ . '/views');

require_once __DIR__ . '/routes.php';