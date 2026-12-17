<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../database/seed.php';
require_once __DIR__ . '/../database/audit.php';

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/core/Flash.php';
require_once __DIR__ . '/core/Csrf.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/Garde.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

initDatabase(DB_PATH);

// Connexion à la base de données
Flight::register('db', 'PDO', [
    'sqlite:' . DB_PATH,
    null,
    null,
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
], function ($pdo) {
    $pdo->exec('PRAGMA foreign_keys = ON;');
    initAuditLog($pdo);
});

Flight::set('flight.views.path', __DIR__ . '/Views');

require_once __DIR__ . '/routes.php';
