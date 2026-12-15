CREATE TABLE IF NOT EXISTS audit_logs (
    id INTEGER PRIMARY KEY,
    actor_id INTEGER,
    action TEXT NOT NULL CHECK (
        action IN ('connexion_echouee', 'archivage', 'restauration', 'suppression_definitive', 'changement_role')
    ),
    target_type TEXT NOT NULL CHECK (
        target_type IN ('utilisateur', 'client', 'categorie', 'produit', 'commande')
    ),
    target_id INTEGER,
    old_role TEXT CHECK (old_role IN ('user', 'manager', 'admin')),
    new_role TEXT CHECK (new_role IN ('user', 'manager', 'admin')),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_audit_logs_action_date ON audit_logs(action, created_at);
CREATE INDEX IF NOT EXISTS idx_audit_logs_actor ON audit_logs(actor_id);
CREATE INDEX IF NOT EXISTS idx_audit_logs_target ON audit_logs(target_type, target_id);
