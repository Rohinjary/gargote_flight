<?php
declare(strict_types=1);

class CustomerValidator
{
    public static function validate(string $name, string $phone): array
    {
        $values = [
            'name' => trim($name),
            'phone' => trim($phone),
        ];

        $normalizedPhone = preg_replace('/\s+/', '', $values['phone']);
        $errors = [];

        if ($values['name'] === '') {
            $errors['name'] = 'Saisissez le nom du client.';
        }

        if ($normalizedPhone !== '' && !preg_match('/\A\+?[0-9]{8,15}\z/', $normalizedPhone)) {
            $errors['phone'] = 'Saisissez de 8 à 15 chiffres, avec un + initial si nécessaire.';
        }

        return [
            'values' => $values,
            'errors' => $errors,
            'phone' => $normalizedPhone === '' ? null : $normalizedPhone,
        ];
    }
}