<?php

require_once __DIR__ . '/helpers.php';

Flight::route('GET /', function () {
    $products = Flight::db()->query(
        'SELECT categories.name AS category, products.name, products.description, products.price
         FROM products
         JOIN categories ON categories.id = products.category_id
         WHERE products.available = 1
           AND products.deleted_at IS NULL
           AND categories.deleted_at IS NULL
         ORDER BY categories.name COLLATE NOCASE, products.name COLLATE NOCASE'
    )->fetchAll();

    Flight::render('catalog', ['products' => $products], 'content');
    Flight::render('layout', ['titre' => 'Menu du jour']);
});
