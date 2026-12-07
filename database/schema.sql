PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    prenom TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    telephone TEXT,
    role TEXT NOT NULL DEFAULT 'user' CHECK (role IN ('user', 'admin')),
    actif INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1)),
    par_page INTEGER NOT NULL DEFAULT 10,
    tentatives INTEGER NOT NULL DEFAULT 0,
    bloque_jusqua TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS taches (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    titre TEXT NOT NULL,
    description TEXT,
    statut TEXT NOT NULL DEFAULT 'a_faire' CHECK (statut IN ('a_faire', 'en_cours', 'terminee')),
    priorite INTEGER NOT NULL DEFAULT 2 CHECK (priorite IN (1, 2, 3)),
    echeance TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT,
    termine_le TEXT,
    deleted_at TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS journal (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER,
    tache_id INTEGER,
    action TEXT NOT NULL,
    details TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (tache_id) REFERENCES taches(id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_taches_user_deleted ON taches(user_id, deleted_at);
CREATE INDEX IF NOT EXISTS idx_taches_statut_echeance ON taches(statut, echeance);
CREATE INDEX IF NOT EXISTS idx_journal_tache ON journal(tache_id);