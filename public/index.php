<?php

ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../app/core/Erreurs.php';

Erreurs::enregistrer();

try {
    require_once __DIR__ . '/../app/bootstrap.php';
    Flight::start();
} catch (Throwable $error) {
    Erreurs::serveur($error);
}
