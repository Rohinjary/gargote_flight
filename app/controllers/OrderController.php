<?php
declare(strict_types=1);

class OrderController
{
    private const IDEMPOTENCY_SESSION_KEY = 'order_idempotency_tokens';
    private const FORM_SESSION_KEY = 'order_create_form';
    private const MAX_IDEMPOTENCY_TOKENS = 20;

    public static function new(): void
    {
        if (!Garde::verifier(['user', 'manager'])) {
            Flight::halt(403, 'Vous devez être connecté comme employé ou gestionnaire.');
            return;
        }

        $form = $_SESSION[self::FORM_SESSION_KEY] ?? [];
        unset($_SESSION[self::FORM_SESSION_KEY]);

        $tokens = self::idempotencyTokens();
        $token = $form['idempotency_token'] ?? null;
        if (
            !is_string($token)
            || !isset($tokens[$token])
            || !is_array($tokens[$token])
            || ($tokens[$token]['status'] ?? null) !== 'issued'
        ) {
            $token = bin2hex(random_bytes(32));
            $tokens[$token] = ['status' => 'issued'];
        }
        $_SESSION[self::IDEMPOTENCY_SESSION_KEY] = array_slice(
            $tokens,
            -self::MAX_IDEMPOTENCY_TOKENS,
            null,
            true
        );

        $repository = new OrderRepository(Flight::db());
        page('commandes/form', [
            'customers' => $repository->customers(),
            'products' => $repository->availableProducts(),
            'values' => $form['values'] ?? [],
            'errors' => $form['errors'] ?? [],
            'idempotencyToken' => $token,
        ], 'Nouvelle commande');
    }

    public static function create(): void
    {
        if (!Garde::verifier(['user', 'manager'])) {
            Flight::halt(403, 'Vous devez être connecté comme employé ou gestionnaire.');
            return;
        }

        if (!self::hasValidCsrf()) {
            Flight::halt(403, 'Le formulaire a expiré ou son jeton CSRF est invalide.');
            return;
        }

        $data = Flight::request()->data;
        $token = $data->idempotency_token;

        if (!is_string($token) || !preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            Flight::halt(409, 'Le jeton de commande est invalide. Rechargez le formulaire.');
            return;
        }

        $tokens = self::idempotencyTokens();
        $tokenState = $tokens[$token] ?? null;

        if (is_array($tokenState) && ($tokenState['status'] ?? null) === 'completed') {
            Flight::redirect(url('/commandes/' . (int) $tokenState['order_id']), 303);
            return;
        }

        $repository = new OrderRepository(Flight::db());
        if (!is_array($tokenState) || ($tokenState['status'] ?? null) !== 'issued') {
            $existingOrderId = $repository->findByIdempotencyKey($token);
            if ($existingOrderId === null) {
                Flight::halt(409, 'Ce formulaire de commande a expiré. Rechargez-le avant de réessayer.');
                return;
            }

            Flight::redirect(url('/commandes/' . $existingOrderId), 303);
            return;
        }

        $result = OrderValidator::validate(
            $data->customer_id,
            $data->product_id,
            $data->quantity
        );
        self::validateSelections($result, $repository);

        if ($result['errors'] !== []) {
            self::storeFormErrors($result, $token);
            Flash::add('error', 'Corrigez les champs signalés pour créer la commande.');
            Flight::redirect(url('/commandes/nouvelle'), 303);
            return;
        }

        try {
            $orderId = $repository->create(
                (int) $result['values']['customer_id'],
                (int) Auth::id(),
                $token,
                $result['lines']
            );
        } catch (DomainException $exception) {
            $result['errors']['lines'] = $exception->getMessage();
            self::storeFormErrors($result, $token);
            Flash::add('error', $exception->getMessage());
            Flight::redirect(url('/commandes/nouvelle'), 303);
            return;
        } catch (PDOException $exception) {
            self::storeFormErrors($result, $token);
            Flash::add('error', 'La commande n’a pas été enregistrée. Vérifiez les données et réessayez.');
            Flight::redirect(url('/commandes/nouvelle'), 303);
            return;
        }

        $tokens[$token] = ['status' => 'completed', 'order_id' => $orderId];
        $_SESSION[self::IDEMPOTENCY_SESSION_KEY] = array_slice(
            $tokens,
            -self::MAX_IDEMPOTENCY_TOKENS,
            null,
            true
        );
        unset($_SESSION[self::FORM_SESSION_KEY]);

        Flash::add('success', 'La commande a été créée.');
        Flight::redirect(url('/commandes/' . $orderId), 303);
    }

    public static function show(string $id): void
    {
        if (!Garde::verifier(['user', 'manager'])) {
            Flight::halt(403, 'Vous devez être connecté pour consulter une commande.');
            return;
        }

        $orderId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($orderId === false) {
            Flight::halt(404, 'Commande introuvable.');
            return;
        }

        $repository = new OrderRepository(Flight::db());
        $order = $repository->findById($orderId);

        if ($order === null) {
            Flight::halt(404, 'Commande introuvable.');
            return;
        }

        page('commandes/show', [
            'order' => $order,
            'lines' => $repository->findLines($orderId),
        ], 'Commande #' . $orderId, [
            ['label' => 'Nouvelle commande', 'url' => '/commandes/nouvelle'],
            ['label' => 'Commande #' . $orderId],
        ]);
    }

    private static function validateSelections(array &$result, OrderRepository $repository): void
    {
        $customerId = $result['values']['customer_id'];
        $customerIds = array_column($repository->customers(), 'id');
        if (
            $customerId !== null
            && !in_array($customerId, array_map('intval', $customerIds), true)
        ) {
            $result['errors']['customer_id'] = 'Le client sélectionné est introuvable ou archivé.';
        }

        $availableIds = array_map(
            'intval',
            array_column($repository->availableProducts(), 'id')
        );
        foreach ($result['lines'] as $line) {
            if (!in_array($line['product_id'], $availableIds, true)) {
                $result['errors']['product_' . $line['form_index']] =
                    'Le produit sélectionné est indisponible ou introuvable.';
            }
        }
    }

    private static function storeFormErrors(array $result, string $idempotencyToken): void
    {
        $_SESSION[self::FORM_SESSION_KEY] = [
            'values' => $result['values'],
            'errors' => $result['errors'],
            'idempotency_token' => $idempotencyToken,
        ];
    }

    private static function hasValidCsrf(): bool
    {
        $token = Flight::request()->data->_csrf_token;

        return Csrf::isValid(is_string($token) ? $token : null);
    }

    private static function idempotencyTokens(): array
    {
        $tokens = $_SESSION[self::IDEMPOTENCY_SESSION_KEY] ?? [];

        return is_array($tokens) ? $tokens : [];
    }
}
