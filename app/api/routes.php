<?php

require_once __DIR__ . '/Reponse.php';
require_once __DIR__ . '/v1/CommandeControllerV1.php';

Flight::route('GET /api/v1/commandes', [CommandeControllerV1::class, 'lister']);
Flight::route('GET /api/v1/commandes/@id', [CommandeControllerV1::class, 'lire']);
Flight::route('POST /api/v1/commandes', [CommandeControllerV1::class, 'creer']);
Flight::route('PUT /api/v1/commandes/@id', [CommandeControllerV1::class, 'modifier']);
Flight::route('DELETE /api/v1/commandes/@id', [CommandeControllerV1::class, 'supprimer']);

