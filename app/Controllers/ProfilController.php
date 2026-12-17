<?php
declare(strict_types=1);

class ProfilController
{
    private const FORM_KEY = 'profile_form';
    private const PASSWORD_ERRORS_KEY = 'profile_password_errors';
    private const PAGE_SIZES = [5, 10, 20, 50];

    public static function show(): void
    {
        if (!Garde::verifier()) {
            Flight::halt(403, 'Connectez-vous pour accéder à votre profil.');
            return;
        }

        $user = Auth::user();
        $form = $_SESSION[self::FORM_KEY] ?? [];
        $passwordErrors = $_SESSION[self::PASSWORD_ERRORS_KEY] ?? [];
        unset($_SESSION[self::FORM_KEY], $_SESSION[self::PASSWORD_ERRORS_KEY]);

        page('profil/index', [
            'user' => $user,
            'values' => $form['values'] ?? $user,
            'errors' => $form['errors'] ?? [],
            'passwordErrors' => $passwordErrors,
            'pageSizes' => self::PAGE_SIZES,
        ], 'Mon profil');
    }

    public static function update(): void
    {
        if (!self::canSubmit()) {
            return;
        }

        $values = [
            'nom' => trim(self::field('nom')),
            'prenom' => trim(self::field('prenom')),
            'telephone' => self::normalizeTelephone(self::field('telephone')),
            'par_page' => self::field('par_page'),
        ];
        $errors = [];

        if (mb_strlen($values['nom']) < 2) {
            $errors['nom'] = 'Saisissez un nom d’au moins 2 caractères.';
        }

        if (mb_strlen($values['prenom']) < 2) {
            $errors['prenom'] = 'Saisissez un prénom d’au moins 2 caractères.';
        }

        $rawPhone = Flight::request()->data->telephone;
        if (is_array($rawPhone) || ($values['telephone'] !== ''
            && !preg_match('/\A[0-9]{8,15}\z/', $values['telephone']))) {
            $errors['telephone'] = 'Saisissez un numéro de 8 à 15 chiffres.';
        }

        if (!in_array($values['par_page'], array_map('strval', self::PAGE_SIZES), true)) {
            $errors['par_page'] = 'Choisissez un nombre de lignes proposé.';
        }

        if ($errors !== []) {
            $_SESSION[self::FORM_KEY] = ['values' => $values, 'errors' => $errors];
            Flash::add('error', 'Corrigez les champs signalés.');
            Flight::redirect(url('/profil'), 303);
            return;
        }

        $repository = new User(Flight::db());
        $repository->updateProfile(
            Auth::id(),
            $values['nom'],
            $values['prenom'],
            $values['telephone'] === '' ? null : $values['telephone'],
            (int) $values['par_page']
        );

        unset($_SESSION[self::FORM_KEY]);
        Flash::add('success', 'Vos informations ont été enregistrées.');
        Flight::redirect(url('/profil'), 303);
    }

    public static function changePassword(): void
    {
        if (!self::canSubmit()) {
            return;
        }

        $repository = new User(Flight::db());
        $id = Auth::id();
        $oldHash = $repository->findPasswordHash($id);
        $current = self::field('current_password');
        $password = self::field('password');
        $confirmation = self::field('confirm_password');
        $errors = [];

        if ($current === '') {
            $errors['current_password'] = 'Saisissez votre mot de passe actuel.';
        } elseif ($oldHash === null || !password_verify($current, $oldHash)) {
            $errors['current_password'] = 'Le mot de passe actuel est incorrect.';
        }

        if (mb_strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
            $errors['password'] = 'Choisissez un mot de passe de 8 caractères minimum et de 72 octets maximum.';
        }

        if ($confirmation === '' || $confirmation !== $password) {
            $errors['confirm_password'] = 'Saisissez le même nouveau mot de passe dans les deux champs.';
        }

        if ($errors !== []) {
            $_SESSION[self::PASSWORD_ERRORS_KEY] = $errors;
            Flash::add('error', 'Le mot de passe n’a pas été modifié. Vérifiez les champs signalés.');
            Flight::redirect(url('/profil'), 303);
            return;
        }

        if (!$repository->updatePassword($id, $oldHash, password_hash($password, PASSWORD_DEFAULT))) {
            Flash::add('warning', 'Le compte a changé entre-temps. Rechargez la page et réessayez.');
            Flight::redirect(url('/profil'), 303);
            return;
        }

        unset($_SESSION[self::PASSWORD_ERRORS_KEY]);
        Auth::login(Auth::user());
        Flash::add('success', 'Votre mot de passe a été modifié.');
        Flight::redirect(url('/profil'), 303);
    }

    private static function canSubmit(): bool
    {
        if (!Garde::verifier()) {
            Flight::halt(403, 'Connectez-vous pour modifier votre profil.');
            return false;
        }

        $token = Flight::request()->data->_csrf_token;

        if (!Csrf::isValid(is_string($token) ? $token : null)) {
            Flight::halt(403, 'Rechargez la page du profil, puis réessayez.');
            return false;
        }

        return true;
    }

    private static function field(string $name): string
    {
        $value = Flight::request()->data->{$name};

        return is_string($value) ? $value : '';
    }


    private static function normalizeTelephone(string $telephone): string
        {
            return preg_replace('/\s+/', '', trim($telephone));
        }
}
