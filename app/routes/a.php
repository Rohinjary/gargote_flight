<?php

require_once __DIR__ . '/../repositories/UserRepository.php';
require_once __DIR__ . '/../services/Validator.php';
require_once __DIR__ . '/../services/UserService.php';
require_once __DIR__ . '/../controllers/AuthController.php';

Flight::route('GET /inscription', [AuthController::class, 'showRegister']);
Flight::route('POST /inscription', [AuthController::class, 'postRegister']);

Flight::route('GET /connexion', [AuthController::class, 'showLogin']);
Flight::route('POST /connexion', [AuthController::class, 'postLogin']);
Flight::route('POST /deconnexion', [AuthController::class, 'postLogout']);

Flight::route('GET /accueil', function () {
    if (!Garde::verifier()) {
        Flight::halt(403, 'Vous devez être connecté pour accéder à cette page.');
        return;
    }

    if (in_array(Auth::user()['role'], ['user', 'manager'], true)) {
        Flight::redirect(url('/'), 303);
        return;
    }

    page('auth/accueil', [], 'Accueil');
});
