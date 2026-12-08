<?php
declare(strict_types=1);

class OrderController
{
    private const IDEMPOTENCY_SESSION_KEY = 'order_idempotency_tokens';
    private const FORM_SESSION_KEY = 'order_create_form';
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

        $filters = [
            'q' => $search,
            'etat' => $status,
            'du' => $dateFrom,
            'au' => $dateTo,
        ];
        $result = (new OrderRepository(Flight::db()))->paginate(
            $search,
            $status,
            $dateFrom,
            $dateTo,
            $requestedPage === false ? 1 : $requestedPage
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

        $repository = new OrderRepository(Flight::db());
        page('commandes/form', [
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

        $repository = new OrderRepository(Flight::db());
        $order = $repository->findById($orderId);

        if ($order === null) {
            Flight::halt(404, 'Commande introuvable.');
            return;
        }

        page('commandes/show', [
            'order' => $order,
            'lines' => $repository->findLines($orderId),
            'returnUrl' => self::returnUrl(Flight::request()->query->retour),
        ], 'Commande #' . $orderId, [
            ['label' => 'Commandes', 'url' => self::returnUrl(Flight::request()->query->retour)],
            ['label' => 'Commande #' . $orderId],
        ]);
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
        if (!is_string($returnQuery) || $returnQuery === '') {
            return url('/commandes');
        }

        parse_str($returnQuery, $params);
        $allowed = ['q', 'etat', 'du', 'au', 'page'];
        $filters = array_intersect_key($params, array_flip($allowed));

        return url('/commandes' . ($filters === [] ? '' : '?' . http_build_query($filters)));
    }

    private static function validateSelections(array &$result, OrderRepository $repository): void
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
}
