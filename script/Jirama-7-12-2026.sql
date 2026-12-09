PRAGMA foreign_keys = ON;

-- 1. UTILISATEURS & AUTHENTIFICATION / PROFIL (Besoins 1, 2, 9)
CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT NOT NULL UNIQUE COLLATE NOCASE,
    password_hash TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'user' CHECK (role IN ('admin', 'user', 'gestionnaire')),
    is_active INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
    last_login_at TEXT DEFAULT NULL,

    created_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%d %H:%M:%S', 'now', 'localtime')),
    updated_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%d %H:%M:%S', 'now', 'localtime'))
);

CREATE INDEX IF NOT EXISTS idx_users_role ON users(role);

-- Sécurité connexion & anti-brute-force (Besoin 1) : suivi par adresse IP.
-- L'identité n'est pas connue avant la vérification des identifiants.
CREATE TABLE IF NOT EXISTS login_attempt (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ip_address TEXT NOT NULL UNIQUE,
    attempts INTEGER NOT NULL DEFAULT 0 CHECK (attempts >= 0),
    last_attempt_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%d %H:%M:%S', 'now'))
);

CREATE INDEX IF NOT EXISTS idx_login_attempt_last_attempt_at
    ON login_attempt(last_attempt_at);

-- Compteur
CREATE TABLE IF NOT EXISTS compteur(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    num_serie INTEGER NOT NULL UNIQUE,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS consommation(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    valeur_kwh REAL NOT NULL
);

CREATE TABLE IF NOT EXISTS releve_consommation(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    compteur_id INTEGER NOT NULL,
    consommation_id INTEGER NOT NULL,
    date_releve DATE NOT NULL,
    FOREIGN KEY (compteur_id) REFERENCES compteur(id),
    FOREIGN KEY (consommation_id) REFERENCES consommation(id),
    UNIQUE (compteur_id, date_releve)
);