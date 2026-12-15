<?php

require_once __DIR__ . '/../repositories/CategoryRepository.php';
require_once __DIR__ . '/../services/CategoryValidator.php';
require_once __DIR__ . '/../controllers/CategoryController.php';
require_once __DIR__ . '/../repositories/ProductRepository.php';
require_once __DIR__ . '/../services/ProductValidator.php';
require_once __DIR__ . '/../controllers/ProductController.php';
require_once __DIR__ . '/../controllers/CatalogController.php';
require_once __DIR__ . '/../repositories/OrderRepository.php';
require_once __DIR__ . '/../services/OrderValidator.php';
require_once __DIR__ . '/../controllers/OrderController.php';
require_once __DIR__ . '/../repositories/TrashRepository.php';
require_once __DIR__ . '/../controllers/TrashController.php';

Flight::route('GET /categories', [CategoryController::class, 'index']);
Flight::route('POST /categories', [CategoryController::class, 'create']);
Flight::route('GET /categories/@id/modifier', [CategoryController::class, 'edit']);
Flight::route('POST /categories/@id/modifier', [CategoryController::class, 'update']);
Flight::route('GET /categories/@id/archiver', [CategoryController::class, 'confirmArchive']);
Flight::route('POST /categories/@id/archiver', [CategoryController::class, 'archive']);

Flight::route('GET /produits', [ProductController::class, 'index']);
Flight::route('POST /produits', [ProductController::class, 'create']);
Flight::route('GET /produits/@id/modifier', [ProductController::class, 'edit']);
Flight::route('POST /produits/@id/modifier', [ProductController::class, 'update']);
Flight::route('GET /produits/@id/archiver', [ProductController::class, 'confirmArchive']);
Flight::route('POST /produits/@id/archiver', [ProductController::class, 'archive']);

Flight::route('GET /catalogue/@id', [CatalogController::class, 'show']);

Flight::route('GET /commandes/nouvelle', [OrderController::class, 'new']);
Flight::route('POST /commandes', [OrderController::class, 'create']);
Flight::route('GET /commandes', [OrderController::class, 'index']);
Flight::route('GET /commandes/@id/modifier', [OrderController::class, 'edit']);
Flight::route('POST /commandes/@id/modifier', [OrderController::class, 'update']);
Flight::route('POST /commandes/@id/servir', [OrderController::class, 'serve']);
Flight::route('GET /commandes/@id/annuler', [OrderController::class, 'confirmCancel']);
Flight::route('POST /commandes/@id/annuler', [OrderController::class, 'cancel']);
Flight::route('GET /commandes/@id', [OrderController::class, 'show']);

Flight::route('GET /corbeille', [TrashController::class, 'index']);
Flight::route('POST /corbeille/@type/@id/restaurer', [TrashController::class, 'restore']);
Flight::route('GET /corbeille/@type/@id/supprimer', [TrashController::class, 'confirmDelete']);
Flight::route('POST /corbeille/@type/@id/supprimer', [TrashController::class, 'delete']);
