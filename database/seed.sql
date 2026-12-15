-- Donnees fictives pour le developpement local uniquement.
-- Mot de passe commun de demonstration : GargoteDemo!2026
-- A executer une seule fois apres schema.sql sur une base neuve.
PRAGMA foreign_keys = ON;
BEGIN;

INSERT INTO users (id, nom, prenom, email, password_hash, role, actif) VALUES
(1, 'Demo', 'Employe', 'user@gargote.test', '$2y$12$fuPZZkzVMfe4fkoLSLQyVufqbNosneU//cU.KOW.W9F30Po2tckL2', 'user', 1),
(2, 'Demo', 'Gestionnaire', 'manager@gargote.test', '$2y$12$fuPZZkzVMfe4fkoLSLQyVufqbNosneU//cU.KOW.W9F30Po2tckL2', 'manager', 1),
(3, 'Demo', 'Admin', 'admin@gargote.test', '$2y$12$fuPZZkzVMfe4fkoLSLQyVufqbNosneU//cU.KOW.W9F30Po2tckL2', 'admin', 1);

INSERT OR IGNORE INTO user_preferences (user_id) VALUES (1), (2), (3);

UPDATE users SET email_verified_at = CURRENT_TIMESTAMP WHERE id IN (1, 2, 3);

INSERT INTO customers (id, name, phone) VALUES
(1, 'Client de passage', NULL),
(2, 'Client Demo A', NULL),
(3, 'Client Demo B', NULL),
(4, 'Client Demo C', NULL);

INSERT INTO categories (id, name) VALUES
(1, 'Plats'), (2, 'Boissons'), (3, 'Desserts');

INSERT INTO products (id, category_id, name, description, price, available) VALUES
(1, 1, 'Riz au poulet', 'Riz et poulet en sauce', 6000, 1),
(2, 1, 'Romazava', 'Plat servi avec du riz', 5000, 1),
(3, 1, 'Ravitoto', 'Ravitoto et riz', 5500, 1),
(4, 2, 'Jus naturel', NULL, 2000, 1),
(5, 2, 'Eau minerale', NULL, 1000, 1),
(6, 3, 'Banane', NULL, 500, 1),
(7, 3, 'Mofo gasy', NULL, 500, 0);

-- Dates relatives : le tableau de bord dispose de ventes recentes.
-- Toutes les dates sont en UTC (format SQLite YYYY-MM-DD HH:MM:SS).
-- Quantites fictives du catalogue de demonstration.
UPDATE products SET stock_quantity = CASE id WHEN 1 THEN 3 WHEN 7 THEN 0 ELSE 12 END;

INSERT INTO orders (id, customer_id, user_id, created_at) VALUES
(1, 1, 1, datetime('now', '-2 days')),
(2, 2, 1, datetime('now', '-1 day')),
(3, 3, 2, datetime('now', '-1 hour')),
(4, 2, 1, datetime('now', '-3 hours'));

INSERT INTO order_lines (order_id, product_id, product_name, quantity, unit_price) VALUES
(1, 1, 'Riz au poulet', 2, 6000),
(1, 5, 'Eau minerale', 2, 1000),
(2, 2, 'Romazava', 1, 5000),
(2, 4, 'Jus naturel', 1, 2000),
(3, 3, 'Ravitoto', 2, 5500),
(3, 6, 'Banane', 2, 500),
(4, 1, 'Riz au poulet', 1, 6000);

UPDATE orders SET status = 'servie', served_at = datetime(created_at, '+20 minutes'), updated_at = datetime(created_at, '+20 minutes') WHERE id IN (1, 2);
UPDATE orders SET status = 'annulee', cancelled_at = datetime(created_at, '+10 minutes'), deleted_at = datetime(created_at, '+10 minutes'), updated_at = datetime(created_at, '+10 minutes'), cancellation_reason = 'Annulation de demonstration' WHERE id = 4;

INSERT INTO order_status_history (order_id, old_status, new_status, user_id, changed_at) VALUES
(1, NULL, 'en_cours', 1, datetime('now', '-2 days')),
(2, NULL, 'en_cours', 1, datetime('now', '-1 day')),
(3, NULL, 'en_cours', 2, datetime('now', '-1 hour')),
(4, NULL, 'en_cours', 1, datetime('now', '-3 hours')),
(1, 'en_cours', 'servie', 1, datetime('now', '-2 days', '+20 minutes')),
(2, 'en_cours', 'servie', 1, datetime('now', '-1 day', '+20 minutes')),
(4, 'en_cours', 'annulee', 1, datetime('now', '-3 hours', '+10 minutes'));

COMMIT;
