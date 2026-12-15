<?php
declare(strict_types=1);

class ProductValidator
{
    public static function validate(
        mixed $name,
        mixed $description,
        mixed $price,
        mixed $categoryId,
        mixed $available,
        mixed $stockQuantity = null
    ): array {
        $errors = [];
        $normalizedName = is_string($name) ? trim($name) : '';
        $normalizedDescription = is_string($description) ? trim($description) : '';
        $normalizedPrice = self::positiveInteger($price);
        $normalizedCategoryId = self::positiveInteger($categoryId);
        $normalizedAvailability = is_string($available) && in_array($available, ['0', '1'], true)
            ? (int) $available
            : null;

        if ($normalizedName === '') {
            $errors['name'] = 'Saisissez le nom du produit.';
        }

        if (!is_string($description)) {
            $errors['description'] = 'Saisissez une description valide.';
        }

        if ($normalizedPrice === null) {
            $errors['price'] = 'Saisissez un prix entier strictement positif.';
        }

        if ($normalizedCategoryId === null) {
            $errors['category_id'] = 'Sélectionnez une catégorie valide.';
        }

        if ($normalizedAvailability === null) {
            $errors['available'] = 'Sélectionnez la disponibilité du produit.';
        }

        $stockValue = is_string($stockQuantity) ? trim($stockQuantity) : $stockQuantity;
        $isEmptyStock = $stockValue === '' || $stockValue === null;
        $normalizedStock = in_array($stockValue, ['0', 0], true)
            ? 0
            : self::positiveInteger($stockValue);

        if (!$isEmptyStock && $normalizedStock === null) {
            $errors['stock_quantity'] = 'Saisissez un nombre entier positif ou nul.';
        }

        return [
            'values' => [
                'name' => $normalizedName,
                'description' => $normalizedDescription,
                'price' => $normalizedPrice,
                'category_id' => $normalizedCategoryId,
                'available' => $normalizedAvailability,
                'stock_quantity' => $normalizedStock,
            ],
            'errors' => $errors,
        ];
    }

    private static function positiveInteger(mixed $value): ?int
    {
        if (!is_string($value) && !is_int($value)) {
            return null;
        }

        $digits = (string) $value;
        if (!preg_match('/\A[0-9]+\z/', $digits)) {
            return null;
        }

        $normalized = ltrim($digits, '0');
        if ($normalized === '' || strlen($normalized) > strlen((string) PHP_INT_MAX)) {
            return null;
        }

        $integer = filter_var($normalized, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $integer === false ? null : $integer;
    }
}
