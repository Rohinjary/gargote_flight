<?php
declare(strict_types=1);

class Validator
{
    public static function normalizeTelephone(string $telephone): string
    {
        return preg_replace('/\s+/', '', trim($telephone));
    }

    public static function validateRegister(array $input, UserRepository $repo): array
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
