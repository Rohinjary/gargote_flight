<?php

Flight::route('GET /', function () {
    Flight::redirect(url('/connexion'), 302);
});

Flight::route('GET /catalogue', function () {
    if (!Garde::verifier(['user', 'manager'])) {
        Flight::halt(403, 'Le catalogue est réservé aux employés et aux gestionnaires.');
        return;
    }

    $products = Flight::db()->query(
        'SELECT categories.name AS category, products.name, products.description, products.price
         FROM products
         JOIN categories ON categories.id = products.category_id
         WHERE products.available = 1
           AND products.deleted_at IS NULL
           AND categories.deleted_at IS NULL
         ORDER BY categories.name COLLATE NOCASE, products.name COLLATE NOCASE'
    )->fetchAll();

    page('catalog', ['products' => $products], 'Menu du jour');
});
