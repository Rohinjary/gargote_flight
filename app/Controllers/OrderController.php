<?php
declare(strict_types=1);

class OrderController
{
    private const IDEMPOTENCY_SESSION_KEY = 'order_idempotency_tokens';
    private const FORM_SESSION_KEY = 'order_create_form';
    private const EDIT_FORM_SESSION_PREFIX = 'order_edit_form_';
    private const MAX_IDEMPOTENCY_TOKENS = 20;

    public static function index(): void
    {
        if (!Garde::verifier(['user', 'manager'])) {
            Flight::halt(403, 'Vous devez être connecté pour consulter les commandes.');
            return;
        }

        $query = Flight::request()->query;
        $search = is_string($query->q) ? trim($query->q) : '';
        $status = in_array($query->etat, ['en_cours', 'servie', 'annulee'], true)
            ? $query->etat
            : 'tous';
        $dateFrom = self::validDate($query->du);
        $dateTo = self::validDate($query->au);
        $requestedPage = is_string($query->page)
            ? filter_var($query->page, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
            : false;

        if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        $overdueOnly = $query->retard === '1';
        $filters = [
            'q' => $search,
            'etat' => $status,
            'du' => $dateFrom,
            'au' => $dateTo,
            'retard' => $overdueOnly ? '1' : '',
        ];
        $result = (new Order(Flight::db()))->paginate(
            $search,
            $status,
            $dateFrom,
            $dateTo,
            $requestedPage === false ? 1 : $requestedPage,
            self::isManager() ? null : Auth::id(),
            $overdueOnly
        );

        page('commandes/index', $result + ['filters' => $filters], 'Commandes');
    }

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

        $repository = new Order(Flight::db());
        page('commandes/form', [
            'products' => $repository->availableProducts(),
            'values' => $form['values'] ?? [],
            'errors' => $form['errors'] ?? [],
            'idempotencyToken' => $token,
        ], 'Nouvelle commande', [
            ['label' => 'Commandes', 'url' => '/commandes'],
            ['label' => 'Nouvelle commande'],
        ]);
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

        $repository = new Order(Flight::db());
        if (!is_array($tokenState) || ($tokenState['status'] ?? null) !== 'issued') {
            $existingOrderId = $repository->findByIdempotencyKey($token);
            if ($existingOrderId === null) {
                Flight::halt(409, 'Ce formulaire de commande a expiré. Rechargez-le avant de réessayer.');
                return;
            }

            Flight::redirect(url('/commandes/' . $existingOrderId), 303);
            return;
        }

        $result = self::validate(
            $data->customer_name,
            $data->customer_phone,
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
                $result['values']['customer_name'],
                $result['values']['normalized_customer_phone'],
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

        $repository = new Order(Flight::db());
        $order = $repository->findById($orderId);

        if ($order === null || !self::canAccessOrder($order)) {
            Flight::halt(404, 'Commande introuvable.');
            return;
        }

        page('commandes/show', [
            'order' => $order,
            'lines' => $repository->findLines($orderId),
            'statusHistory' => $repository->statusHistoryForOrder($orderId),
            'returnQuery' => self::returnQuery(Flight::request()->query->retour),
            'returnUrl' => self::returnUrl(Flight::request()->query->retour),
        ], 'Commande #' . $orderId, [
            ['label' => 'Commandes', 'url' => self::returnUrl(Flight::request()->query->retour)],
            ['label' => 'Commande #' . $orderId],
        ]);
    }

    public static function edit(string $id): void
    {
        if (!Garde::verifier(['user', 'manager'])) {
            Flight::halt(403, 'Vous devez être connecté pour modifier une commande.');
            return;
        }

        $orderId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $repository = new Order(Flight::db());
        $order = $orderId === false ? null : $repository->findById($orderId);

        if ($order === null || !self::canAccessOrder($order)) {
            Flight::halt(404, 'Commande introuvable.');
            return;
        }
        if ($order['status'] !== 'en_cours') {
            Flight::halt(409, 'Seules les commandes en cours peuvent être modifiées.');
            return;
        }

        $orderId = (int) $order['id'];
        $formKey = self::editFormKey($orderId);
        $form = $_SESSION[$formKey] ?? [];
        unset($_SESSION[$formKey]);

        $lines = $repository->findLines($orderId);
        page('commandes/edit', [
            'order' => $order,
            'lines' => $lines,
            'products' => $repository->productsForOrder($orderId),
            'values' => $form['values'] ?? [],
            'errors' => $form['errors'] ?? [],
            'returnQuery' => self::returnQuery(Flight::request()->query->retour),
        ], 'Modifier la commande #' . $order['id'], [
            ['label' => 'Commandes', 'url' => self::returnUrl(Flight::request()->query->retour)],
            ['label' => 'Commande #' . $order['id'], 'url' => self::detailUrl(
                $orderId,
                self::returnQuery(Flight::request()->query->retour)
            )],
            ['label' => 'Modifier'],
        ]);
    }

    public static function update(string $id): void
    {
        if (!Garde::verifier(['user', 'manager'])) {
            Flight::halt(403, 'Vous devez être connecté pour modifier une commande.');
            return;
        }
        if (!self::hasValidCsrf()) {
            Flight::halt(403, 'Rechargez le formulaire, puis réessayez.');
            return;
        }

        $orderId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $repository = new Order(Flight::db());
        $order = $orderId === false ? null : $repository->findById($orderId);
        if ($order === null || !self::canAccessOrder($order)) {
            Flight::halt(404, 'Commande introuvable.');
            return;
        }
        if ($order['status'] !== 'en_cours') {
            Flight::halt(409, 'Seules les commandes en cours peuvent être modifiées.');
            return;
        }

        $data = Flight::request()->data;
        $result = self::validateLines($data->product_id, $data->quantity);
        if ($result['errors'] !== []) {
            $_SESSION[self::editFormKey((int) $order['id'])] = $result;
            Flash::add('error', 'Corrigez les lignes signalées.');
            $returnQuery = self::returnQuery(Flight::request()->query->retour);
            $query = $returnQuery === '' ? '' : '?' . http_build_query(['retour' => $returnQuery]);
            Flight::redirect(url('/commandes/' . (int) $order['id'] . '/modifier' . $query), 303);
            return;
        }

        try {
            if (!$repository->updateLines((int) $order['id'], $result['lines'])) {
                Flight::halt(409, 'La commande n’est plus en cours; elle ne peut pas être modifiée.');
                return;
            }
        } catch (DomainException $exception) {
            $_SESSION[self::editFormKey((int) $order['id'])] = [
                'values' => $result['values'],
                'errors' => ['lines' => $exception->getMessage()],
            ];
            Flash::add('error', $exception->getMessage());
            $returnQuery = self::returnQuery(Flight::request()->query->retour);
            $query = $returnQuery === '' ? '' : '?' . http_build_query(['retour' => $returnQuery]);
            Flight::redirect(url('/commandes/' . (int) $order['id'] . '/modifier' . $query), 303);
            return;
        }

        Flash::add('success', 'La commande a été mise à jour. Les prix existants ont été conservés.');
        Flight::redirect(
            self::detailUrl((int) $order['id'], self::returnQuery(Flight::request()->query->retour)),
            303
        );
    }

    public static function serve(string $id): void
    {
        if (!Garde::verifier(['user', 'manager'])) {
            Flight::halt(403, 'Vous devez être connecté pour servir une commande.');
            return;
        }
        if (!self::hasValidCsrf()) {
            Flight::halt(403, 'Rechargez la page, puis réessayez.');
            return;
        }

        $orderId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($orderId === false) {
            Flight::halt(404, 'Commande introuvable.');
            return;
        }

        $repository = new Order(Flight::db());
        $order = $repository->findById($orderId);
        if ($order === null || !self::canAccessOrder($order)) {
            Flight::halt(404, 'Commande introuvable.');
            return;
        }
        if ($order['status'] !== 'en_cours' || !$repository->serve($orderId)) {
            Flight::halt(409, 'Seule une commande en cours peut être servie.');
            return;
        }

        Flash::add('success', 'La commande a été marquée comme servie.');
        Flight::redirect(
            self::detailUrl($orderId, self::returnQuery(Flight::request()->query->retour)),
            303
        );
    }

    public static function confirmCancel(string $id): void
    {
        if (!Garde::verifier(['manager'])) {
            Flight::halt(403, 'Seul un gestionnaire peut annuler une commande.');
            return;
        }

        $orderId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $repository = new Order(Flight::db());
        $order = $orderId === false ? null : $repository->findById($orderId);

        if ($order === null) {
            Flight::halt(404, 'Commande introuvable.');
            return;
        }
        if ($order['status'] !== 'en_cours') {
            Flight::halt(409, 'Seule une commande en cours peut être annulée.');
            return;
        }

        page('commandes/cancel', [
            'order' => $order,
            'returnQuery' => self::returnQuery(Flight::request()->query->retour),
        ], 'Annuler la commande #' . $order['id'], [
            ['label' => 'Commandes', 'url' => self::returnUrl(Flight::request()->query->retour)],
            ['label' => 'Commande #' . $order['id'], 'url' => self::detailUrl(
                (int) $order['id'],
                self::returnQuery(Flight::request()->query->retour)
            )],
            ['label' => 'Annuler'],
        ]);
    }

    public static function cancel(string $id): void
    {
        if (!Garde::verifier(['manager'])) {
            Flight::halt(403, 'Seul un gestionnaire peut annuler une commande.');
            return;
        }
        if (!self::hasValidCsrf()) {
            Flight::halt(403, 'Rechargez le formulaire, puis réessayez.');
            return;
        }

        $orderId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $repository = new Order(Flight::db());
        $order = $orderId === false ? null : $repository->findById($orderId);
        if ($order === null) {
            Flight::halt(404, 'Commande introuvable.');
            return;
        }
        if ($order['status'] !== 'en_cours') {
            Flight::halt(409, 'Seule une commande en cours peut être annulée.');
            return;
        }

        $reason = Flight::request()->data->cancellation_reason;
        $reason = is_string($reason) ? trim($reason) : '';
        if ($reason === '' || mb_strlen($reason) > 500) {
            Flash::add('error', 'Saisissez un motif d’annulation de 1 à 500 caractères.');
            Flight::redirect(self::cancelUrl(
                (int) $order['id'],
                self::returnQuery(Flight::request()->query->retour)
            ), 303);
            return;
        }

        if (!$repository->cancel((int) $order['id'], $reason)) {
            Flight::halt(409, 'La commande n’est plus en cours; elle ne peut pas être annulée.');
            return;
        }

        Flash::add('success', 'La commande a été annulée et archivée. Son historique est conservé.');
        Flight::redirect(
            self::detailUrl(
                (int) $order['id'],
                self::returnQuery(Flight::request()->query->retour)
            ),
            303
        );
    }

    private static function editFormKey(int $orderId): string
    {
        return self::EDIT_FORM_SESSION_PREFIX . $orderId;
    }

    private static function isManager(): bool
    {
        return (Auth::user()['role'] ?? null) === 'manager';
    }

    /**
     * @param array<string, mixed> $order
     */
    private static function canAccessOrder(array $order): bool
    {
        return self::isManager()
            || (Auth::id() !== null && (int) $order['user_id'] === Auth::id());
    }

    private static function validDate(mixed $value): string
    {
        if (
            !is_string($value)
            || !preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $value)
        ) {
            return '';
        }

        [$year, $month, $day] = array_map('intval', explode('-', $value));

        return checkdate($month, $day, $year) ? $value : '';
    }

    private static function returnUrl(mixed $returnQuery): string
    {
        $query = self::returnQuery($returnQuery);

        return url('/commandes' . ($query === '' ? '' : '?' . $query));
    }

    private static function returnQuery(mixed $returnQuery): string
    {
        if (!is_string($returnQuery) || $returnQuery === '') {
            return '';
        }

        parse_str($returnQuery, $params);
        $allowed = ['q', 'etat', 'du', 'au', 'page', 'retard'];
        $filters = array_intersect_key($params, array_flip($allowed));

        return http_build_query($filters);
    }

    private static function detailUrl(int $orderId, string $returnQuery): string
    {
        $query = $returnQuery === '' ? '' : '?' . http_build_query(['retour' => $returnQuery]);

        return url('/commandes/' . $orderId . $query);
    }

    private static function cancelUrl(int $orderId, string $returnQuery): string
    {
        $query = $returnQuery === '' ? '' : '?' . http_build_query(['retour' => $returnQuery]);

        return url('/commandes/' . $orderId . '/annuler' . $query);
    }

    private static function validateSelections(array &$result, Order $repository): void
    {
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


    private static function validate(
            mixed $customerName,
            mixed $customerPhone,
            mixed $productIds,
            mixed $quantities
        ): array
        {
            $errors = [];
            $normalizedCustomerName = is_string($customerName) ? trim($customerName) : '';
            $phone = is_string($customerPhone) ? trim($customerPhone) : '';
            $normalizedCustomerPhone = preg_replace('/\s+/', '', $phone);
    
            if ($normalizedCustomerName === '') {
                $errors['customer_name'] = 'Saisissez le nom du client.';
            }
    
            if ($normalizedCustomerPhone === '') {
                $errors['customer_phone'] = 'Saisissez le numéro de téléphone du client.';
            } elseif (!preg_match('/\A\+?[0-9]{8,15}\z/', $normalizedCustomerPhone)) {
                $errors['customer_phone'] = 'Saisissez de 8 à 15 chiffres, avec un + initial si nécessaire.';
            }
    
            $lineResult = self::validateLines($productIds, $quantities);
            $errors += $lineResult['errors'];
    
            return [
                'values' => [
                    'customer_name' => $normalizedCustomerName,
                    'customer_phone' => $phone,
                    'normalized_customer_phone' => $normalizedCustomerPhone,
                ] + $lineResult['values'],
                'errors' => $errors,
                'lines' => $lineResult['lines'],
            ];
        }
    
        private static function validateLines(mixed $productIds, mixed $quantities): array
        {
            $errors = [];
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
