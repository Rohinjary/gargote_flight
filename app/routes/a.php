<?php

require_once __DIR__ . '/../repositories/UserRepository.php';
require_once __DIR__ . '/../repositories/AuditLogRepository.php';
require_once __DIR__ . '/../repositories/CustomerRepository.php';
require_once __DIR__ . '/../repositories/DashboardRepository.php';
require_once __DIR__ . '/../repositories/PasswordResetRepository.php';

require_once __DIR__ . '/../services/Validator.php';
require_once __DIR__ . '/../services/UserService.php';
require_once __DIR__ . '/../services/CustomerValidator.php';

require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../controllers/CustomerController.php';
require_once __DIR__ . '/../controllers/AdminController.php';
require_once __DIR__ . '/../controllers/AuditLogController.php';
require_once __DIR__ . '/../controllers/ProfilController.php';
require_once __DIR__ . '/../repositories/UserPreferenceRepository.php';
require_once __DIR__ . '/../controllers/PreferencesController.php';
require_once __DIR__ . '/../controllers/DashboardController.php';
require_once __DIR__ . '/../controllers/PasswordResetController.php';

require_once __DIR__ . '/../repositories/EmailVerificationRepository.php';
require_once __DIR__ . '/../services/EmailVerificationService.php';
require_once __DIR__ . '/../controllers/EmailVerificationController.php';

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

Flight::route('GET /accueil', function () {
    if (!Garde::verifier()) {
        Flight::halt(403, 'Vous devez être connecté pour accéder à cette page.');
        return;
    }

    if (in_array(Auth::user()['role'], ['user', 'manager'], true)) {
        Flight::redirect(url('/catalogue'), 303);
        return;
    }

    page('auth/accueil', [], 'Accueil');
});
