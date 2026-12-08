<?php

require_once __DIR__ . '/../repositories/CategoryRepository.php';
require_once __DIR__ . '/../services/CategoryValidator.php';
require_once __DIR__ . '/../controllers/CategoryController.php';

Flight::route('GET /categories', [CategoryController::class, 'index']);
Flight::route('POST /categories', [CategoryController::class, 'create']);
Flight::route('GET /categories/@id/modifier', [CategoryController::class, 'edit']);
Flight::route('POST /categories/@id/modifier', [CategoryController::class, 'update']);
Flight::route('GET /categories/@id/archiver', [CategoryController::class, 'confirmArchive']);
Flight::route('POST /categories/@id/archiver', [CategoryController::class, 'archive']);
