<?php

require_once __DIR__ . '/../repositories/UserRepository.php';
require_once __DIR__ . '/../services/Validator.php';
require_once __DIR__ . '/../services/UserService.php';
require_once __DIR__ . '/../controllers/AuthController.php';

Flight::route('GET /inscription', [AuthController::class, 'showRegister']);
Flight::route('POST /inscription', [AuthController::class, 'postRegister']);