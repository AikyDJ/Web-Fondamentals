ALTER TABLE user ADD COLUMN client_id INTEGER REFERENCES client(id) ON DELETE CASCADE;

CREATE TABLE IF NOT EXISTS client(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    prenom TEXT NOT NULL,
    adresse TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE COLLATE NOCASE,
    telephone TEXT NOT NULL UNIQUE,
    created_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%d %H:%M:%S', 'now', 'localtime')),
    updated_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%d %H:%M:%S', 'now', 'localtime'))
);

SELECT * FROM sqlite_master WHERE type = 'table';

INSERT INTO client (nom, prenom, adresse, email, telephone) VALUES
('Rabe', 'Andry', '123 Rue Principale, Antananarivo', 'rab.andry@example.com', '1134567890');