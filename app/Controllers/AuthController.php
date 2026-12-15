<?php
declare(strict_types=1);

class AuthController
{
    private const REGISTER_FORM = 'register_form';

    public static function home(): void
    {
        if (!Garde::verifier()) {
            Flight::halt(403, 'Vous devez être connecté pour accéder à cette page.');
            return;
        }

        if (in_array(Auth::user()['role'], ['user', 'manager'], true)) {
            Flight::redirect(url('/catalogue'), 303);
            return;
        }

        page('auth/accueil', [], 'Accueil');
    }

    public static function showRegister(): void
    {
        if (Garde::verifier()) {
            Flight::halt(403, 'Cette page est réservée aux visiteurs.');
            return;
        }

        $form = $_SESSION[self::REGISTER_FORM] ?? [];
        unset($_SESSION[self::REGISTER_FORM]);

        page('auth/register', [
            'values' => $form['values'] ?? [],
            'errors' => $form['errors'] ?? [],
        ], 'Créer un compte');
    }

    public static function postRegister(): void
    {
        if (Garde::verifier()) {
            Flight::halt(403, 'Cette action est réservée aux visiteurs.');
            return;
        }

        $data = Flight::request()->data;
        $token = $data->_csrf_token;

        if (!Csrf::isValid(is_string($token) ? $token : null)) {
            Flight::halt(403, 'Le formulaire a expiré ou son jeton est invalide. Rechargez la page et réessayez.');
            return;
        }

        $input = [];
        foreach (['nom', 'prenom', 'email', 'telephone', 'password', 'confirm_password'] as $field) {
            $value = $data->{$field};
            $input[$field] = is_string($value) ? $value : '';
        }

        $repo = new User(Flight::db());
        $result = self::validateRegister($input, $repo);

        $errors = $result['errors'];

        if ($result['ok']) {
            $values = $result['values'];
            if ($repo->create($values['nom'], $values['prenom'], $values['email'], password_hash($input['password'], PASSWORD_DEFAULT), $values['telephone'])) {
                unset($_SESSION[self::REGISTER_FORM]);
                $email = $result['values']['email'];
                $user = $repo->findByEmail($email);
                if ($user !== null && EmailVerificationController::sendVerification((int) $user['id'], $email, $email)) {
                    Flash::add('success', 'Compte créé. Vérifiez votre adresse. Le compte doit aussi être activé par un administrateur.');
                } else {
                    Flash::add('warning', 'Compte créé. Utilisez la page de renvoi pour demander un lien de vérification.');
                }
                Flight::redirect(url('/inscription'), 303);
                return;
            }

            $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }

        $_SESSION[self::REGISTER_FORM] = [
            'values' => $result['values'],
            'errors' => $errors,
        ];

        Flash::add('error', 'Corrigez les champs signalés pour créer votre compte.');
        Flight::redirect(url('/inscription'), 303);
    }

    public static function showLogin(): void
    {
        if (Garde::verifier()) {
            Flight::redirect(url('/accueil'), 303);
            return;
        }

        $email = $_SESSION['login_email'] ?? '';
        unset($_SESSION['login_email']);

        page('auth/login', ['email' => $email], 'Connexion');
    }

    public static function postLogin(): void
    {
        if (Garde::verifier()) {
            Flight::halt(403, 'Vous êtes déjà connecté.');
            return;
        }

        $data = Flight::request()->data;
        $token = $data->_csrf_token;

        if (!Csrf::isValid(is_string($token) ? $token : null)) {
            Flight::halt(403, 'Formulaire invalide. Rechargez la page et réessayez.');
            return;
        }

        $rawEmail = $data->email;
        $email = is_string($rawEmail) ? strtolower(trim($rawEmail)) : '';
        $password = $data->password;

        $repository = new User(Flight::db());
        $user = filter_var($email, FILTER_VALIDATE_EMAIL)
            ? $repository->findByEmail($email)
            : null;

        if ($user === null || !is_string($password)
            || str_contains($password, "\0") || strlen($password) > 72
            || !password_verify($password, $user['password_hash'])
            || (int) $user['actif'] !== 1) {
            $_SESSION['login_email'] = $email;
            (new AuditLog(Flight::db()))->logFailedLogin($user === null ? null : (int) $user['id']);
            Flash::add('error', 'Connexion impossible. Vérifiez vos identifiants ou contactez un administrateur.');
            Flight::redirect(url('/connexion'), 303);
            return;
        }

        if ($user['email_verified_at'] === null) {
            (new AuditLog(Flight::db()))->logFailedLogin((int) $user['id']);
            $_SESSION['login_email'] = $email;
            Flash::add('warning', 'Vérifiez votre adresse e-mail avant de vous connecter.');
            Flight::redirect(url('/verification-email/renvoyer'), 303);
            return;
        }

        unset($_SESSION['login_email']);
        $preference = (new UserPreference(Flight::db()))->findForUser((int) $user['id']);
        $_SESSION['app_language'] = in_array($preference['language'] ?? null, ['fr', 'mg'], true)
            ? $preference['language'] : 'fr';
        Auth::login($user);
        Flash::add('success', t('Vous êtes connecté.'));
        Flight::redirect(url('/accueil'), 303);
    }

    public static function postLogout(): void
    {
        $token = Flight::request()->data->_csrf_token;

        if (!Csrf::isValid(is_string($token) ? $token : null)) {
            Flight::halt(403, 'Formulaire invalide. Rechargez la page et réessayez.');
            return;
        }

        if (!Garde::verifier()) {
            Flight::halt(403, 'Vous devez être connecté pour effectuer cette action.');
            return;
        }

        Auth::logout();
        Flash::add('success', 'Vous êtes déconnecté.');
        Flight::redirect(url('/connexion'), 303);
    }


    private static function normalizeTelephone(string $telephone): string
        {
            return preg_replace('/\s+/', '', trim($telephone));
        }
    
    private static function validateRegister(array $input, User $repo): array
        {
            $values = [
                'nom' => trim($input['nom']),
                'prenom' => trim($input['prenom']),
                'email' => strtolower(trim($input['email'])),
                'telephone' => self::normalizeTelephone($input['telephone']),
            ];
    
            $password = $input['password'];
            $confirmation = $input['confirm_password'];
            $errors = [];
    
            if (mb_strlen($values['nom']) < 2) {
                $errors['nom'] = 'Le nom doit contenir au moins 2 caractères.';
            }
    
            if (mb_strlen($values['prenom']) < 2) {
                $errors['prenom'] = 'Le prénom doit contenir au moins 2 caractères.';
            }
    
            if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = 'Saisissez une adresse e-mail valide.';
            } elseif ($repo->emailExists($values['email'])) {
                $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
            }
    
            if (mb_strlen($password) < 8 || strlen($password) > 72
                || str_contains($password, "\0")) {
                $errors['password'] = 'Choisissez un mot de passe de 8 caractères minimum et de 72 octets maximum, sans caractère nul.';
            }
    
            if ($confirmation === '' || $confirmation !== $password) {
                $errors['confirm_password'] = 'Saisissez le même mot de passe dans les deux champs.';
            }
    
            if (!preg_match('/\A[0-9]{8,15}\z/', $values['telephone'])) {
                $errors['telephone'] = 'Le téléphone doit contenir entre 8 et 15 chiffres.';
            }
    
            return [
                'ok' => $errors === [],
                'errors' => $errors,
                'values' => $values,
            ];
        }
}
