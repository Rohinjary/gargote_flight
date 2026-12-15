CREATE TABLE IF NOT EXISTS order_status_history (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id INTEGER NOT NULL REFERENCES orders(id) ON DELETE RESTRICT,
    old_status TEXT CHECK (old_status IS NULL OR old_status IN ('en_cours', 'servie', 'annulee')),
    new_status TEXT NOT NULL CHECK (new_status IN ('en_cours', 'servie', 'annulee')),
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    changed_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_order_status_history_order_date
    ON order_status_history(order_id, changed_at, id);

INSERT INTO order_status_history (order_id, old_status, new_status, user_id, changed_at)
SELECT orders.id, NULL, orders.status, orders.user_id, orders.created_at
FROM orders;
