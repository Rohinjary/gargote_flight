CREATE TABLE IF NOT EXISTS user_preferences (
    user_id INTEGER PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
    language TEXT NOT NULL DEFAULT 'fr' CHECK (trim(language) <> ''),
    notifications_enabled INTEGER NOT NULL DEFAULT 1
        CHECK (notifications_enabled IN (0, 1))
);

INSERT OR IGNORE INTO user_preferences (user_id)
SELECT id FROM users;

CREATE TRIGGER IF NOT EXISTS user_preferences_after_user_insert
AFTER INSERT ON users
BEGIN
    INSERT INTO user_preferences (user_id) VALUES (NEW.id);
END;
