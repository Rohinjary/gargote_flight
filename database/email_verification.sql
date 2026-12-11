PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS email_verifications (
    user_id INTEGER PRIMARY KEY REFERENCES users(id) ON DELETE RESTRICT,
    current_email TEXT NOT NULL COLLATE NOCASE,
    target_email TEXT NOT NULL COLLATE NOCASE,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at INTEGER NOT NULL,
    sent_at INTEGER NOT NULL
);