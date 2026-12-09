-- Anti-brute-force par adresse IP (Besoin 1).
-- Une ligne par IP ; elle est purgée automatiquement après 24 h par
-- LoginAttemptRepository::purgeExpired() à chaque tentative de connexion.
CREATE TABLE IF NOT EXISTS login_attempt (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ip_address TEXT NOT NULL UNIQUE,
    attempts INTEGER NOT NULL DEFAULT 0 CHECK (attempts >= 0),
    last_attempt_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%d %H:%M:%S', 'now'))
);

CREATE INDEX IF NOT EXISTS idx_login_attempt_last_attempt_at
    ON login_attempt(last_attempt_at);

-- L'ancien suivi par utilisateur n'est plus utilisé : au moment du login,
-- l'identité n'est pas encore connue. Le suivi se fait désormais par IP.
ALTER TABLE users DROP COLUMN login_attempts;
ALTER TABLE users DROP COLUMN locked_until;
