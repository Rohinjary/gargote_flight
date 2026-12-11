<?php
declare(strict_types=1);

class EmailVerificationController
{
    private const SESSION_TOKEN = 'email_verification_token';

    public static function showResend(): void
    {
        page('auth/resend-verification', [], 'Renvoyer le lien de vérification');
    }

    public static function resend(): void
    {
        if (!self::validCsrf()) {
            return;
        }

        $email = strtolower(trim(self::field('email')));

        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $users = new UserRepository(Flight::db());
            $user = $users->findByEmail($email);

            if ($user !== null && $user['email_verified_at'] === null) {
                self::service()->send((int) $user['id'], $email, $email);
            }
        }

        Flash::add('info', 'Si une vérification est nécessaire, un lien pourra être envoyé.');
        Flight::redirect(url('/verification-email/renvoyer'), 303);
    }

    public static function showConfirm(): void
    {
        header('Cache-Control: no-store');
        header('Referrer-Policy: no-referrer');

        $token = Flight::request()->query->token;

        if ($token !== null) {
            unset($_SESSION[self::SESSION_TOKEN]);

            if (is_string($token) && preg_match('/\\A[a-f0-9]{64}\\z/', $token)) {
                $_SESSION[self::SESSION_TOKEN] = $token;
            }

            Flight::redirect(url('/verification-email'), 303);
            return;
        }

        page('auth/verify-email', [
            'hasToken' => isset($_SESSION[self::SESSION_TOKEN]),
        ], 'Confirmer l’adresse e-mail');
    }

    public static function confirm(): void
    {
        if (!self::validCsrf()) {
            return;
        }

        $token = $_SESSION[self::SESSION_TOKEN] ?? null;
        unset($_SESSION[self::SESSION_TOKEN]);

        $repository = new EmailVerificationRepository(Flight::db());

        if (is_string($token) && $repository->confirm(hash('sha256', $token), time())) {
            Flash::add('success', 'Adresse e-mail vérifiée.');
            Flight::redirect(url(Auth::id() === null ? '/connexion' : '/profil'), 303);
            return;
        }

        Flash::add('error', 'Le lien est expiré, déjà utilisé ou l’adresse n’est plus disponible.');
        Flight::redirect(url('/verification-email'), 303);
    }

    public static function requestChange(): void
    {
        if (!Garde::verifier()) {
            Flight::halt(403, 'Connectez-vous pour modifier votre adresse.');
            return;
        }

        if (!self::validCsrf()) {
            return;
        }

        $currentEmail = Auth::user()['email'];
        $targetEmail = strtolower(trim(self::field('email')));
        $users = new UserRepository(Flight::db());
        $user = $users->findByEmail($currentEmail);

        if ($user === null || !password_verify(self::field('current_password'), $user['password_hash'])) {
            Flash::add('error', 'Le mot de passe actuel est incorrect.');
        } elseif (!filter_var($targetEmail, FILTER_VALIDATE_EMAIL) || $targetEmail === $currentEmail) {
            Flash::add('error', 'Saisissez une adresse e-mail valide et différente de l’actuelle.');
        } elseif ($users->emailExists($targetEmail)) {
            Flash::add('error', 'Cette adresse e-mail est déjà utilisée.');
        } elseif (self::service()->send((int) $user['id'], $currentEmail, $targetEmail)) {
            Flash::add('success', 'Un lien a été demandé pour la nouvelle adresse. Votre adresse actuelle reste active jusqu’à la confirmation.');
        } else {
            Flash::add('warning', 'Le lien n’a pas pu être envoyé. Attendez une minute, puis réessayez.');
        }

        Flight::redirect(url('/profil'), 303);
    }

    private static function service(): EmailVerificationService
    {
        return new EmailVerificationService(new EmailVerificationRepository(Flight::db()));
    }

    private static function field(string $name): string
    {
        $value = Flight::request()->data->{$name};

        return is_string($value) ? $value : '';
    }

    private static function validCsrf(): bool
    {
        if (Csrf::isValid(self::field('_csrf_token'))) {
            return true;
        }

        Flight::halt(403, 'Rechargez le formulaire, puis réessayez.');
        return false;
    }
}