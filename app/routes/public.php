<?php

require_once __DIR__ . '/../repositories/CatalogRepository.php';
require_once __DIR__ . '/../controllers/CatalogController.php';

Flight::route('GET /', function () {
    Flight::redirect(url('/connexion'), 302);
});

Flight::route('GET /catalogue', [CatalogController::class, 'index']);
