<?php
declare(strict_types=1);

class CustomerController
{
    private const FORM_SESSION_KEY = 'customer_create_form';

    public static function index(): void
    {
        if (!Garde::verifier(['user', 'manager'])) {
            Flight::halt(403, 'Vous n’avez pas accès à la liste des clients.');
            return;
        }

        $query = Flight::request()->query;

        $search = is_string($query->q) ? trim($query->q) : '';
        $archive = in_array($query->archive, ['actifs', 'archives', 'tous'], true)
            ? $query->archive
            : 'actifs';
        $sort = $query->tri === 'telephone' ? 'telephone' : 'nom';
        $direction = $query->sens === 'desc' ? 'desc' : 'asc';
        $requestedPage = is_string($query->page)
            ? filter_var($query->page, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
            : false;

        $form = $_SESSION[self::FORM_SESSION_KEY] ?? [];
        unset($_SESSION[self::FORM_SESSION_KEY]);

        $repository = new Customer(Flight::db());
        $result = $repository->paginate(
            $search,
            $archive,
            $sort,
            $direction,
            $requestedPage === false ? 1 : $requestedPage,
            (int) (Auth::user()['par_page'] ?? 10)
        );

        page('clients/index', $result + [
            'filters' => ['q' => $search, 'archive' => $archive, 'tri' => $sort, 'sens' => $direction],
            'values' => $form['values'] ?? [],
            'errors' => $form['errors'] ?? [],
        ], 'Clients');
    }

    public static function show(string $id): void
    {
        if (!Garde::verifier(['user', 'manager'])) {
            Flight::halt(403, 'Vous n’avez pas accès à cette fiche client.');
            return;
        }

        $customerId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($customerId === false) {
            Flight::halt(404, 'Client introuvable.');
            return;
        }

        $repository = new Customer(Flight::db());
        $customer = $repository->findById($customerId);

        if ($customer === null) {
            Flight::halt(404, 'Client introuvable.');
            return;
        }

        $navigation = self::navigation();
        page('clients/show', $navigation + [
            'customer' => $customer,
            'orders' => $repository->findOrders($customerId),
        ], 'Fiche client', [
            ['label' => 'Clients', 'url' => $navigation['listUrl']],
            ['label' => $customer['name']],
        ]);
    }

    public static function create(): void
    {
        if (!Garde::verifier(['user', 'manager'])) {
            Flight::halt(403, 'Vous n’avez pas le droit de créer un client.');
            return;
        }

        if (!self::hasValidCsrf()) {
            Flight::halt(403, 'Le formulaire a expiré ou son jeton est invalide. Rechargez la page et réessayez.');
            return;
        }

        $result = self::validateForm();

        if ($result['errors'] !== []) {
            $_SESSION[self::FORM_SESSION_KEY] = [
                'values' => $result['values'],
                'errors' => $result['errors'],
            ];
            Flash::add('error', 'Corrigez les champs signalés pour ajouter le client.');
            Flight::redirect(url('/clients'), 303);
            return;
        }

        $repository = new Customer(Flight::db());
        $repository->create($result['values']['name'], $result['phone']);

        unset($_SESSION[self::FORM_SESSION_KEY]);
        Flash::add('success', 'Le client a été ajouté.');
        Flight::redirect(url('/clients'), 303);
    }

    private static function validateForm(): array
    {
        $data = Flight::request()->data;
        $name = $data->name;
        $phone = $data->phone;
        $result = self::validate(
            is_string($name) ? $name : '',
            is_string($phone) ? $phone : ''
        );

        if (is_array($phone)) {
            $result['errors']['phone'] = 'Saisissez un seul numéro de téléphone.';
        }

        return $result;
    }

    private static function hasValidCsrf(): bool
    {
        $token = Flight::request()->data->_csrf_token;

        return Csrf::isValid(is_string($token) ? $token : null);
    }

    private static function findActiveCustomer(Customer $repository, string $id): ?array
    {
        $customerId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $customer = $customerId === false ? null : $repository->findById($customerId);

        if ($customer === null) {
            Flight::halt(404, 'Client introuvable.');
            return null;
        }

        if ($customer['deleted_at'] !== null) {
            Flight::halt(409, 'Ce client est déjà archivé.');
            return null;
        }

        return $customer;
    }

    public static function edit(string $id): void
    {
        if (!Garde::verifier(['user', 'manager'])) {
            Flight::halt(403, 'Vous n’avez pas le droit de modifier ce client.');
            return;
        }

        $repository = new Customer(Flight::db());
        $customer = self::findActiveCustomer($repository, $id);

        if ($customer === null) {
            return;
        }

        $formKey = 'customer_edit_form_' . $customer['id'];
        $form = $_SESSION[$formKey] ?? [];
        unset($_SESSION[$formKey]);

        $navigation = self::navigation();
        page('clients/edit', $navigation + [
            'customer' => $customer,
            'values' => $form['values'] ?? $customer,
            'errors' => $form['errors'] ?? [],
        ], 'Modifier le client', [
            ['label' => 'Clients', 'url' => $navigation['listUrl']],
            ['label' => $customer['name'], 'url' => '/clients/' . (int) $customer['id'] . $navigation['returnSuffix']],
            ['label' => 'Modifier'],
        ]);
    }

    public static function update(string $id): void
    {
        if (!Garde::verifier(['user', 'manager'])) {
            Flight::halt(403, 'Vous n’avez pas le droit de modifier ce client.');
            return;
        }

        if (!self::hasValidCsrf()) {
            Flight::halt(403, 'Rechargez le formulaire, puis réessayez.');
            return;
        }

        $repository = new Customer(Flight::db());
        $customer = self::findActiveCustomer($repository, $id);

        if ($customer === null) {
            return;
        }

        $customerId = (int) $customer['id'];
        $formKey = 'customer_edit_form_' . $customerId;
        $path = '/clients/' . $customerId;
        $result = self::validateForm();

        if ($result['errors'] !== []) {
            $_SESSION[$formKey] = [
                'values' => $result['values'],
                'errors' => $result['errors'],
            ];

            Flash::add('error', 'Corrigez les champs signalés.');
            Flight::redirect(url($path . '/modifier' . self::navigation()['returnSuffix']), 303);
            return;
        }

        if (!$repository->update($customerId, $result['values']['name'], $result['phone'])) {
            Flight::halt(409, 'Ce client ne peut plus être modifié.');
            return;
        }

        unset($_SESSION[$formKey]);
        Flash::add('success', 'Les informations du client ont été mises à jour.');
        Flight::redirect(url($path . self::navigation()['returnSuffix']), 303);
    }

    public static function confirmArchive(string $id): void
    {
        if (!Garde::verifier(['manager'])) {
            Flight::halt(403, 'Seul un gestionnaire peut archiver un client.');
            return;
        }

        $repository = new Customer(Flight::db());
        $customer = self::findActiveCustomer($repository, $id);

        if ($customer !== null) {
            $navigation = self::navigation();
            page('clients/archive', $navigation + ['customer' => $customer], 'Archiver le client', [
                ['label' => 'Clients', 'url' => $navigation['listUrl']],
                ['label' => $customer['name'], 'url' => '/clients/' . (int) $customer['id'] . $navigation['returnSuffix']],
                ['label' => 'Archiver'],
            ]);
        }
    }

    public static function archive(string $id): void
    {
        if (!Garde::verifier(['manager'])) {
            Flight::halt(403, 'Seul un gestionnaire peut archiver un client.');
            return;
        }

        if (!self::hasValidCsrf()) {
            Flight::halt(403, 'Rechargez la page de confirmation, puis réessayez.');
            return;
        }

        $repository = new Customer(Flight::db());
        $customer = self::findActiveCustomer($repository, $id);

        if ($customer === null) {
            return;
        }

        $customerId = (int) $customer['id'];

        if (!$repository->archive($customerId)) {
            Flight::halt(409, 'Ce client est déjà archivé.');
            return;
        }

        unset($_SESSION['customer_edit_form_' . $customerId]);
        Flash::add('success', 'Le client a été archivé. Ses commandes restent dans son historique.');
        Flight::redirect(url('/clients/' . $customerId . self::navigation()['returnSuffix']), 303);
    }

    private static function navigation(): array
    {
        $raw = Flight::request()->query->retour;
        parse_str(is_string($raw) ? $raw : '', $params);
        $allowed = array_flip(['q', 'archive', 'tri', 'sens', 'page']);
        $filters = array_filter(array_intersect_key($params, $allowed), 'is_string');
        $query = http_build_query($filters);

        return [
            'listUrl' => '/clients' . ($query === '' ? '' : '?' . $query),
            'returnSuffix' => $query === '' ? '' : '?' . http_build_query(['retour' => $query]),
        ];
    }


    private static function validate(string $name, string $phone): array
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
