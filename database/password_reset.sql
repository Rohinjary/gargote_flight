PRAGMA foreign_keys = ON;
BEGIN;

CREATE TABLE IF NOT EXISTS password_resets (
    id INTEGER PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at INTEGER NOT NULL,
    used_at INTEGER
);

CREATE INDEX IF NOT EXISTS idx_password_resets_user
    ON password_resets(user_id);

CREATE TABLE IF NOT EXISTS password_reset_requests (
    id INTEGER PRIMARY KEY,
    email_key TEXT NOT NULL,
    requested_at INTEGER NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_password_reset_requests_email_date
    ON password_reset_requests(email_key, requested_at);

COMMIT;