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

        $repository = new CustomerRepository(Flight::db());
        $result = $repository->paginate(
            $search,
            $archive,
            $sort,
            $direction,
            $requestedPage === false ? 1 : $requestedPage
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

        $repository = new CustomerRepository(Flight::db());
        $customer = $repository->findById($customerId);

        if ($customer === null) {
            Flight::halt(404, 'Client introuvable.');
            return;
        }

        page('clients/show', [
            'customer' => $customer,
            'orders' => $repository->findOrders($customerId),
        ], 'Fiche client', [
            ['label' => 'Clients', 'url' => '/clients'],
            ['label' => $customer['name']],
        ]);
    }

    public static function create(): void
    {
        if (!Garde::verifier(['user', 'manager'])) {
            Flight::halt(403, 'Vous n’avez pas le droit de créer un client.');
            return;
        }

        $data = Flight::request()->data;
        $token = $data->_csrf_token;

        if (!Csrf::isValid(is_string($token) ? $token : null)) {
            Flight::halt(403, 'Le formulaire a expiré ou son jeton est invalide. Rechargez la page et réessayez.');
            return;
        }

        $name = $data->name;
        $phone = $data->phone;
        $result = CustomerValidator::validate(
            is_string($name) ? $name : '',
            is_string($phone) ? $phone : ''
        );

        if (is_array($phone)) {
            $result['errors']['phone'] = 'Saisissez un seul numéro de téléphone.';
        }

        if ($result['errors'] !== []) {
            $_SESSION[self::FORM_SESSION_KEY] = [
                'values' => $result['values'],
                'errors' => $result['errors'],
            ];
            Flash::add('error', 'Corrigez les champs signalés pour ajouter le client.');
            Flight::redirect(url('/clients'), 303);
            return;
        }

        $repository = new CustomerRepository(Flight::db());
        $repository->create($result['values']['name'], $result['phone']);

        unset($_SESSION[self::FORM_SESSION_KEY]);
        Flash::add('success', 'Le client a été ajouté.');
        Flight::redirect(url('/clients'), 303);
    }
}