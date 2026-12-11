-- Jirama SQLite schema read by `php runway seed` (see app/commands/SeedCommand.php).
--
-- This file is the single source of truth for the tables the seeder rebuilds.
-- It mirrors the updated structure from script/jirama-11-12-2026.sql:
--   users, login_attempt, client (id_user), type_compteur,
--   compteur (type_compteur_id), releve_consommation (valeur_cons).
--
-- The seeder drops and recreates these tables, then inserts the demo data
-- (test users, one client, one meter and two readings) from PHP.

PRAGMA foreign_keys = OFF;

DROP TABLE IF EXISTS login_attempt;
DROP TABLE IF EXISTS releve_consommation;
DROP TABLE IF EXISTS compteur;
DROP TABLE IF EXISTS type_compteur;
DROP TABLE IF EXISTS client;
DROP TABLE IF EXISTS users;

PRAGMA foreign_keys = ON;

-- 1. Utilisateurs, authentification et profil
CREATE TABLE users (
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

-- Sécurité connexion et anti-brute-force (suivi par adresse IP)
CREATE TABLE login_attempt (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ip_address TEXT NOT NULL UNIQUE,
    attempts INTEGER NOT NULL DEFAULT 0 CHECK (attempts >= 0),
    last_attempt_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%d %H:%M:%S', 'now'))
);

CREATE INDEX IF NOT EXISTS idx_login_attempt_last_attempt_at
    ON login_attempt(last_attempt_at);

-- Client rattaché à un compte utilisateur
CREATE TABLE client (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_user INTEGER NOT NULL,
    nom TEXT NOT NULL,
    prenom TEXT NOT NULL,
    adresse TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE COLLATE NOCASE,
    telephone TEXT NOT NULL UNIQUE,
    created_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%d %H:%M:%S', 'now', 'localtime')),
    updated_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%d %H:%M:%S', 'now', 'localtime')),
    FOREIGN KEY (id_user) REFERENCES users(id)
);

-- Types de compteur (données de référence)
CREATE TABLE type_compteur (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    lib VARCHAR(255) NOT NULL
);

INSERT INTO type_compteur (lib) VALUES ('Electricite'), ('Eau');

-- Compteur
CREATE TABLE compteur (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    num_serie INTEGER NOT NULL UNIQUE,
    type_compteur_id INTEGER NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (type_compteur_id) REFERENCES type_compteur(id)
);

-- Relevé de consommation
CREATE TABLE releve_consommation (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    compteur_id INTEGER NOT NULL,
    valeur_cons INTEGER NOT NULL,
    date_releve DATE NOT NULL,
    FOREIGN KEY (compteur_id) REFERENCES compteur(id),
    UNIQUE (compteur_id, date_releve)
);
