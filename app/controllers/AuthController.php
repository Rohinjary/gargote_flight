<?php
declare(strict_types=1);

class AuthController
{
    private const REGISTER_FORM = 'register_form';

    public static function showRegister(): void
    {
        if (Auth::user() !== null) {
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
        if (Auth::user() !== null) {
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

        $repo = new UserRepository(Flight::db());
        $result = Validator::validateRegister($input, $repo);

        $errors = $result['errors'];

        if ($result['ok']) {
            $service = new UserService($repo);

            if ($service->register($result['values'], $input['password'])) {
                unset($_SESSION[self::REGISTER_FORM]);
                Flash::add('success', 'Compte créé. Il doit être activé avant la connexion.');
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
}
