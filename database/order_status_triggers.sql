CREATE TRIGGER IF NOT EXISTS order_status_history_insert
AFTER INSERT ON orders
BEGIN
    INSERT INTO order_status_history (order_id, old_status, new_status, user_id, changed_at)
    VALUES (
        NEW.id,
        NULL,
        NEW.status,
        COALESCE(gargote_audit_actor(), NEW.user_id),
        NEW.created_at
    );
END;

CREATE TRIGGER IF NOT EXISTS order_status_history_update
AFTER UPDATE OF status ON orders
WHEN OLD.status <> NEW.status
BEGIN
    INSERT INTO order_status_history (order_id, old_status, new_status, user_id)
    VALUES (
        NEW.id,
        OLD.status,
        NEW.status,
        COALESCE(gargote_audit_actor(), NEW.user_id)
    );
END;
