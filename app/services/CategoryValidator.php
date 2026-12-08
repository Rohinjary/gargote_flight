<?php
declare(strict_types=1);

class CategoryValidator
{
    public static function validate(string $name): array
    {
        $value = trim($name);
        $errors = [];

        if ($value === '') {
            $errors['name'] = 'Saisissez le nom de la catégorie.';
        }

        return [
            'values' => ['name' => $value],
            'errors' => $errors,
        ];
    }
}
