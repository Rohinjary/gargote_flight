-- Gargote : SQLite. A executer sur une base neuve.
PRAGMA foreign_keys = ON;
BEGIN;

CREATE TABLE users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL CHECK (trim(nom) <> ''),
    prenom TEXT NOT NULL CHECK (trim(prenom) <> ''),
    email TEXT NOT NULL COLLATE NOCASE UNIQUE CHECK (trim(email) <> '' AND email = trim(email)),
    password_hash TEXT NOT NULL,
    email_verified_at TEXT,
    telephone TEXT,
    role TEXT NOT NULL DEFAULT 'user' CHECK (role IN ('user', 'manager', 'admin')),
    actif INTEGER NOT NULL DEFAULT 0 CHECK (actif IN (0, 1)),
    par_page INTEGER NOT NULL DEFAULT 10 CHECK (typeof(par_page) = 'integer' AND par_page > 0),
    tentatives INTEGER NOT NULL DEFAULT 0 CHECK (typeof(tentatives) = 'integer' AND tentatives >= 0),
    bloque_jusqua TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE user_preferences (
    user_id INTEGER PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
    language TEXT NOT NULL DEFAULT 'fr' CHECK (trim(language) <> ''),
    notifications_enabled INTEGER NOT NULL DEFAULT 1
        CHECK (notifications_enabled IN (0, 1))
);

CREATE TRIGGER user_preferences_after_user_insert
AFTER INSERT ON users
BEGIN
    INSERT INTO user_preferences (user_id) VALUES (NEW.id);
END;

CREATE TABLE customers (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL CHECK (trim(name) <> ''),
    phone TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT,
    deleted_at TEXT
);

CREATE TABLE categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL COLLATE NOCASE UNIQUE CHECK (trim(name) <> ''),
    deleted_at TEXT
);

CREATE TABLE products (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    category_id INTEGER NOT NULL REFERENCES categories(id) ON DELETE RESTRICT,
    name TEXT NOT NULL CHECK (trim(name) <> ''),
    description TEXT,
    price INTEGER NOT NULL CHECK (typeof(price) = 'integer' AND price > 0),
    available INTEGER NOT NULL DEFAULT 1 CHECK (available IN (0, 1)),
    stock_quantity INTEGER CHECK (stock_quantity IS NULL OR (typeof(stock_quantity) = 'integer' AND stock_quantity >= 0)),
    deleted_at TEXT
);

CREATE TABLE orders (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    customer_id INTEGER NOT NULL REFERENCES customers(id) ON DELETE RESTRICT,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    -- Nullable pour les commandes de demonstration et les donnees anterieures.
    idempotency_key TEXT,
    status TEXT NOT NULL DEFAULT 'en_cours' CHECK (status IN ('en_cours', 'servie', 'annulee')),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT,
    served_at TEXT,
    cancelled_at TEXT,
    cancellation_reason TEXT,
    deleted_at TEXT,
    CHECK (
        (status = 'en_cours' AND served_at IS NULL AND cancelled_at IS NULL AND cancellation_reason IS NULL)
        OR (status = 'servie' AND served_at IS NOT NULL AND cancelled_at IS NULL AND cancellation_reason IS NULL)
        OR (status = 'annulee' AND served_at IS NULL AND cancelled_at IS NOT NULL AND cancellation_reason IS NOT NULL AND trim(cancellation_reason) <> '')
    ),
    CHECK (deleted_at IS NULL OR status = 'annulee'),
    CHECK (served_at IS NULL OR served_at >= created_at),
    CHECK (cancelled_at IS NULL OR cancelled_at >= created_at)
);

CREATE TABLE order_lines (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id INTEGER NOT NULL REFERENCES orders(id) ON DELETE RESTRICT,
    product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE RESTRICT,
    product_name TEXT NOT NULL CHECK (trim(product_name) <> ''),
    quantity INTEGER NOT NULL CHECK (typeof(quantity) = 'integer' AND quantity > 0),
    unit_price INTEGER NOT NULL CHECK (typeof(unit_price) = 'integer' AND unit_price > 0),
    UNIQUE (order_id, product_id)
);

CREATE TABLE order_status_history (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id INTEGER NOT NULL REFERENCES orders(id) ON DELETE RESTRICT,
    old_status TEXT CHECK (old_status IS NULL OR old_status IN ('en_cours', 'servie', 'annulee')),
    new_status TEXT NOT NULL CHECK (new_status IN ('en_cours', 'servie', 'annulee')),
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    changed_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Index pour les jointures et les filtres courants.
CREATE INDEX idx_customers_name ON customers(name);
CREATE INDEX idx_products_category ON products(category_id);
CREATE INDEX idx_orders_customer ON orders(customer_id);
CREATE INDEX idx_orders_user ON orders(user_id);
CREATE INDEX idx_orders_status_date ON orders(status, created_at);
CREATE UNIQUE INDEX idx_orders_idempotency_key ON orders(idempotency_key);
CREATE INDEX idx_order_lines_product ON order_lines(product_id);
CREATE INDEX idx_order_status_history_order_date ON order_status_history(order_id, changed_at, id);

COMMIT;
