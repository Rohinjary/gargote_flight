<?php
declare(strict_types=1);

class PasswordResetController
{
    private const TOKEN_LIFETIME = 30 * 60;
    private const RESET_CODE_KEY = 'password_reset_code';

    public static function showRequest(): void
    {
        page('auth/forgot', [], 'Mot de passe oublié');
    }

    public static function requestLink(): void
    {
        if (!self::validCsrf()) {
            return;
        }

        $email = strtolower(trim(self::field('email')));

        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $db = Flight::db();
            $repository = new PasswordResetRepository($db);
            $now = time();

            if ($repository->recordRequest($email, $now)) {
                $user = (new UserRepository($db))->findByEmail($email);

                if ($user !== null && (int) $user['actif'] === 1) {
                    $token = bin2hex(random_bytes(32));
                    $repository->saveToken(
                        (int) $user['id'],
                        hash('sha256', $token),
                        $now + self::TOKEN_LIFETIME
                    );

                    self::writeDemoLink($email, $token);
                }
            }
        }

        Flash::add('info', 'Si un compte peut être réinitialisé, vous recevrez un lien.');
        Flight::redirect(url('/mot-de-passe-oublie'), 303);
    }

    public static function showReset(): void
    {
        header('Cache-Control: no-store');
        header('Referrer-Policy: no-referrer');

        $query = Flight::request()->query;
        $queryToken = $query->token;

        if ($queryToken !== null) {
            unset($_SESSION[self::RESET_CODE_KEY]);

            if (self::validTokenFormat($queryToken)) {
                $_SESSION[self::RESET_CODE_KEY] = $queryToken;
            }

            Flight::redirect(url('/reinitialisation'), 303);
            return;
        }

        $token = $_SESSION[self::RESET_CODE_KEY] ?? null;
        $repository = new PasswordResetRepository(Flight::db());
        $valid = self::validTokenFormat($token)
            && $repository->isUsable(hash('sha256', $token), time());

        if (!$valid) {
            unset($_SESSION[self::RESET_CODE_KEY]);
        }

        page('auth/reset', ['valid' => $valid], 'Réinitialiser le mot de passe');
    }

    public static function reset(): void
    {
        if (!self::validCsrf()) {
            return;
        }

        $token = $_SESSION[self::RESET_CODE_KEY] ?? null;
        $repository = new PasswordResetRepository(Flight::db());

        if (!self::validTokenFormat($token)
            || !$repository->isUsable(hash('sha256', $token), time())) {
            self::invalidLink();
            return;
        }

        $password = self::field('password');

        if (mb_strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
            Flash::add('error', 'Choisissez un mot de passe de 8 caractères minimum et de 72 octets maximum.');
            Flight::redirect(url('/reinitialisation'), 303);
            return;
        }

        if ($password !== self::field('confirm_password')) {
            Flash::add('error', 'Les deux mots de passe doivent être identiques.');
            Flight::redirect(url('/reinitialisation'), 303);
            return;
        }

        $result = $repository->consume(hash('sha256', $token), $password, time());

        if ($result === PasswordResetRepository::RESET_SAME_PASSWORD) {
            Flash::add('error', 'Choisissez un mot de passe différent de l’actuel.');
            Flight::redirect(url('/reinitialisation'), 303);
            return;
        }

        if ($result === PasswordResetRepository::RESET_INVALID_TOKEN) {
            self::invalidLink();
            return;
        }

        unset($_SESSION[self::RESET_CODE_KEY]);

        if (Auth::user() !== null) {
            Auth::logout();
        }

        Flash::add('success', 'Mot de passe modifié. Vous pouvez vous connecter.');
        Flight::redirect(url('/connexion'), 303);
    }

    private static function invalidLink(): void
    {
        unset($_SESSION[self::RESET_CODE_KEY]);
        Flash::add('error', 'Ce lien est invalide, expiré ou déjà utilisé. Demandez-en un nouveau.');
        Flight::redirect(url('/mot-de-passe-oublie'), 303);
    }

    private static function validTokenFormat(mixed $token): bool
    {
        return is_string($token) && preg_match('/\A[a-f0-9]{64}\z/', $token) === 1;
    }

    private static function validCsrf(): bool
    {
        if (!Csrf::isValid(self::field('_csrf_token'))) {
            Flight::halt(403, 'Rechargez le formulaire, puis réessayez.');
            return false;
        }

        return true;
    }

    private static function field(string $name): string
    {
        $value = Flight::request()->data->{$name};

        return is_string($value) ? $value : '';
    }

    private static function writeDemoLink(string $email, string $token): void
    {
        if (getenv('GARGOTE_RESET_DEMO') !== '1') {
            return;
        }

        $link = 'http://localhost:8080/reinitialisation?' . http_build_query(['token' => $token]);
        $path = dirname(DB_PATH) . '/password-reset-demo.log';
        $entry = gmdate('c') . ' ' . $email . ' ' . $link . PHP_EOL;

        // Une nouvelle boîte de démonstration est lisible seulement par son propriétaire.
        $previousMask = umask(0077);

        try {
            if (file_put_contents($path, $entry, FILE_APPEND | LOCK_EX) === false) {
                error_log('Gargote : écriture du journal de réinitialisation impossible.');
            }
        } catch (Throwable $error) {
            error_log('Gargote : écriture du journal de réinitialisation impossible.');
        } finally {
            umask($previousMask);
        }
    }
}
