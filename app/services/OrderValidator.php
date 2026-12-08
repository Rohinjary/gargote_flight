<?php
declare(strict_types=1);

class OrderValidator
{
    public static function validate(mixed $customerId, mixed $productIds, mixed $quantities): array
    {
        $errors = [];
        $normalizedCustomerId = self::positiveInteger($customerId);

        if ($normalizedCustomerId === null) {
            $errors['customer_id'] = 'Sélectionnez un client valide.';
        }

        $productIds = is_array($productIds) ? array_values($productIds) : [];
        $quantities = is_array($quantities) ? array_values($quantities) : [];
        $lines = [];
        $seenProducts = [];
        $hasLineInput = false;

        $lineCount = max(count($productIds), count($quantities));
        for ($index = 0; $index < $lineCount; $index++) {
            $rawProductId = $productIds[$index] ?? '';
            $rawQuantity = $quantities[$index] ?? '';
            $productIsBlank = $rawProductId === '' || $rawProductId === null;
            $quantityIsBlank = $rawQuantity === '' || $rawQuantity === null;

            if ($productIsBlank && $quantityIsBlank) {
                continue;
            }

            $hasLineInput = true;
            $productId = self::positiveInteger($rawProductId);
            $quantity = self::positiveInteger($rawQuantity);

            if ($productId === null) {
                $errors['product_' . $index] = 'Sélectionnez un produit valide pour cette ligne.';
                continue;
            }

            if ($quantity === null) {
                $errors['quantity_' . $index] = 'Saisissez une quantité entière strictement positive.';
                continue;
            }

            if (isset($seenProducts[$productId])) {
                $errors['product_' . $index] = 'Un même produit ne peut apparaître qu’une fois.';
                continue;
            }

            $seenProducts[$productId] = true;
            $lines[] = [
                'product_id' => $productId,
                'quantity' => $quantity,
                'form_index' => $index,
            ];
        }

        if (!$hasLineInput) {
            $errors['lines'] = 'Ajoutez au moins une ligne de produit.';
        }

        return [
            'values' => [
                'customer_id' => $normalizedCustomerId,
                'product_ids' => $productIds,
                'quantities' => $quantities,
            ],
            'errors' => $errors,
            'lines' => $lines,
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
