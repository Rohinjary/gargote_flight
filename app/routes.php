<?php

// Modèles puis contrôleurs : les routes ne font que relier les URL aux actions.
require_once __DIR__ . '/Models/AuditLog.php';
require_once __DIR__ . '/Models/Catalog.php';
require_once __DIR__ . '/Models/Category.php';
require_once __DIR__ . '/Models/Customer.php';
require_once __DIR__ . '/Models/Dashboard.php';
require_once __DIR__ . '/Models/EmailVerification.php';
require_once __DIR__ . '/Models/Journal.php';
require_once __DIR__ . '/Models/Order.php';
require_once __DIR__ . '/Models/OrderReporting.php';
require_once __DIR__ . '/Models/PasswordReset.php';
require_once __DIR__ . '/Models/Product.php';
require_once __DIR__ . '/Models/Trash.php';
require_once __DIR__ . '/Models/User.php';
require_once __DIR__ . '/Models/UserPreference.php';

require_once __DIR__ . '/Controllers/AdminController.php';
require_once __DIR__ . '/Controllers/AuditLogController.php';
require_once __DIR__ . '/Controllers/AuthController.php';
require_once __DIR__ . '/Controllers/CatalogController.php';
require_once __DIR__ . '/Controllers/CategoryController.php';
require_once __DIR__ . '/Controllers/CustomerController.php';
require_once __DIR__ . '/Controllers/DashboardController.php';
require_once __DIR__ . '/Controllers/EmailVerificationController.php';
require_once __DIR__ . '/Controllers/OrderController.php';
require_once __DIR__ . '/Controllers/PasswordResetController.php';
require_once __DIR__ . '/Controllers/PreferencesController.php';
require_once __DIR__ . '/Controllers/ProductController.php';
require_once __DIR__ . '/Controllers/ProfilController.php';
require_once __DIR__ . '/Controllers/TrashController.php';
Flight::route('GET /', [CatalogController::class, 'root']);

Flight::route('GET /catalogue', [CatalogController::class, 'index']);

Flight::route('GET /dashboard', [DashboardController::class, 'index']);

Flight::route('GET /inscription', [AuthController::class, 'showRegister']);
Flight::route('POST /inscription', [AuthController::class, 'postRegister']);

Flight::route('GET /connexion', [AuthController::class, 'showLogin']);
Flight::route('POST /connexion', [AuthController::class, 'postLogin']);
Flight::route('POST /deconnexion', [AuthController::class, 'postLogout']);

Flight::route('GET /clients', [CustomerController::class, 'index']);
Flight::route('POST /clients', [CustomerController::class, 'create']);

Flight::route('GET /clients/@id/modifier', [CustomerController::class, 'edit']);
Flight::route('POST /clients/@id/modifier', [CustomerController::class, 'update']);
Flight::route('GET /clients/@id/supprimer', [CustomerController::class, 'confirmArchive']);
Flight::route('POST /clients/@id/supprimer', [CustomerController::class, 'archive']);
Flight::route('GET /clients/@id', [CustomerController::class, 'show']);

Flight::route('GET /admin/journal', [AuditLogController::class, 'index']);
Flight::route('GET /admin/utilisateurs', [AdminController::class, 'index']);
Flight::route('POST /admin/utilisateurs/@id/role', [AdminController::class, 'changeRole']);
Flight::route('POST /admin/utilisateurs/@id/activer', [AdminController::class, 'activate']);
Flight::route('GET /admin/utilisateurs/@id/desactiver', [AdminController::class, 'confirmDeactivate']);
Flight::route('POST /admin/utilisateurs/@id/desactiver', [AdminController::class, 'deactivate']);
Flight::route('GET /admin/utilisateurs/@id', [AdminController::class, 'show']);

Flight::route('GET /profil', [ProfilController::class, 'show']);
Flight::route('POST /profil', [ProfilController::class, 'update']);
Flight::route('POST /profil/mot-de-passe', [ProfilController::class, 'changePassword']);
Flight::route('GET /preferences', [PreferencesController::class, 'show']);
Flight::route('POST /preferences', [PreferencesController::class, 'update']);

Flight::route('GET /mot-de-passe-oublie', [PasswordResetController::class, 'showRequest']);
Flight::route('POST /mot-de-passe-oublie', [PasswordResetController::class, 'requestLink']);
Flight::route('GET /reinitialisation', [PasswordResetController::class, 'showReset']);
Flight::route('POST /reinitialisation', [PasswordResetController::class, 'reset']);

Flight::route('GET /verification-email/renvoyer', [EmailVerificationController::class, 'showResend']);
Flight::route('POST /verification-email/renvoyer', [EmailVerificationController::class, 'resend']);
Flight::route('GET /verification-email', [EmailVerificationController::class, 'showConfirm']);
Flight::route('POST /verification-email', [EmailVerificationController::class, 'confirm']);
Flight::route('POST /profil/email', [EmailVerificationController::class, 'requestChange']);

Flight::route('GET /accueil', [AuthController::class, 'home']);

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
