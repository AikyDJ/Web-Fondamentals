<?php

declare(strict_types=1);

namespace App\Command;

use App\Utils\Config;
use App\Utils\DatabaseFactory;
use App\Utils\Env;
use flight\commands\AbstractBaseCommand;
use flight\database\SimplePdo;
use RuntimeException;
use Throwable;

/**
 * Create the Jirama SQLite schema and insert safe demo data.
 *
 * Usage: php runway seed
 */
class SeedCommand extends AbstractBaseCommand
{
    /**
     * @param array<string,mixed> $config From .runway-config.json
     */
    public function __construct(array $config)
    {
        parent::__construct('seed', 'Create the Jirama schema and insert demo data', $config);
    }

    public function execute(): void
    {
        $io = $this->io();
        $projectRoot = getcwd();
        if ($projectRoot === false) {
            $io->error('Unable to determine project root (getcwd failed).', true);
            return;
        }

        try {
            Env::load($projectRoot . DIRECTORY_SEPARATOR . '.env');
            $configFile = $projectRoot . DIRECTORY_SEPARATOR . 'app'
                . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'config.php';
            if (!is_file($configFile)) {
                throw new RuntimeException(
                    'app/config/config.php not found. Copy config_sample.php first.'
                );
            }

            $fileConfig = require $configFile;
            if (!is_array($fileConfig)) {
                throw new RuntimeException('config.php must return an array.');
            }

            $config = new Config(Config::mergeEnv($fileConfig, $_ENV));
            $db = DatabaseFactory::create($config);
            if ($db->getAttribute(\PDO::ATTR_DRIVER_NAME) !== 'sqlite') {
                throw new RuntimeException('The Jirama seeder currently supports SQLite only.');
            }

            self::seed($db);
            $io->ok('Jirama schema and demo data are ready.', true);
        } catch (Throwable $e) {
            $io->error($e->getMessage(), true);
        }
    }

    public static function seed(SimplePdo $db): void
    {
        $db->exec('PRAGMA foreign_keys = ON');
        $db->exec(
            "CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                email TEXT NOT NULL UNIQUE COLLATE NOCASE,
                password_hash TEXT NOT NULL,
                role TEXT NOT NULL DEFAULT 'user'
                    CHECK (role IN ('admin', 'user', 'gestionnaire')),
                is_active INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
                login_attempts INTEGER NOT NULL DEFAULT 0,
                locked_until TEXT DEFAULT NULL,
                last_login_at TEXT DEFAULT NULL,
                created_at TEXT NOT NULL DEFAULT
                    (strftime('%Y-%m-%d %H:%M:%S', 'now', 'localtime')),
                updated_at TEXT NOT NULL DEFAULT
                    (strftime('%Y-%m-%d %H:%M:%S', 'now', 'localtime'))
            )"
        );
        $db->exec('CREATE INDEX IF NOT EXISTS idx_users_role ON users(role)');
        $db->exec(
            'CREATE TABLE IF NOT EXISTS client (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                id_user INTEGER NOT NULL,
                nom TEXT NOT NULL,
                prenom TEXT NOT NULL,
                adresse TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE COLLATE NOCASE,
                telephone TEXT NOT NULL UNIQUE,
                created_at TEXT NOT NULL DEFAULT
                    (strftime(\'%Y-%m-%d %H:%M:%S\', \'now\', \'localtime\')),
                updated_at TEXT NOT NULL DEFAULT
                    (strftime(\'%Y-%m-%d %H:%M:%S\', \'now\', \'localtime\')),
                FOREIGN KEY (id_user) REFERENCES users(id)
            )'
        );
        $db->exec(
            'CREATE TABLE IF NOT EXISTS compteur (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                num_serie INTEGER NOT NULL UNIQUE,
                FOREIGN KEY (user_id) REFERENCES users(id)
            )'
        );
        $db->exec(
            'CREATE TABLE IF NOT EXISTS consommation (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                valeur_kwh REAL NOT NULL
            )'
        );
        $db->exec(
            'CREATE TABLE IF NOT EXISTS releve_consommation (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                compteur_id INTEGER NOT NULL,
                consommation_id INTEGER NOT NULL,
                date_releve DATE NOT NULL,
                FOREIGN KEY (compteur_id) REFERENCES compteur(id),
                FOREIGN KEY (consommation_id) REFERENCES consommation(id),
                UNIQUE (compteur_id, date_releve)
            )'
        );

        $db->beginTransaction();
        try {
            $passwordHash = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
            $userInsert = $db->prepare(
                "INSERT OR IGNORE INTO users (email, password_hash, role, is_active)
                 VALUES (?, ?, 'user', 0)"
            );
            $userInsert->execute(['demo@jirama.test', $passwordHash]);

            $clientInsert = $db->prepare(
                'INSERT OR IGNORE INTO client (nom, prenom, adresse, email, telephone)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $clientInsert->execute(['Rakoto', 'Hery', 'Analakely', 'client@jirama.test', '0340000000']);

            $userId = $db->fetchField(
                'SELECT id FROM users WHERE email = ?',
                ['demo@jirama.test']
            );
            if ($userId === false || $userId === null) {
                throw new RuntimeException('Unable to find the demo user after inserting it.');
            }

            $meterId = $db->fetchField(
                'SELECT id FROM compteur WHERE num_serie = ?',
                [74001234]
            );
            if ($meterId === false || $meterId === null) {
                $meterInsert = $db->prepare(
                    'INSERT INTO compteur (user_id, num_serie) VALUES (?, ?)'
                );
                $meterInsert->execute([(int) $userId, 74001234]);
                $meterId = $db->fetchField(
                    'SELECT id FROM compteur WHERE num_serie = ?',
                    [74001234]
                );
            }
            if ($meterId === false || $meterId === null) {
                throw new RuntimeException('Unable to find the demo meter after inserting it.');
            }

            $readings = [
                ['2026-12-01', 128.5],
                ['2026-12-07', 134.2],
            ];
            $readingExists = $db->prepare(
                'SELECT id FROM releve_consommation
                 WHERE compteur_id = ? AND date_releve = ?'
            );
            $consumptionInsert = $db->prepare(
                'INSERT INTO consommation (valeur_kwh) VALUES (?)'
            );
            $readingInsert = $db->prepare(
                'INSERT INTO releve_consommation
                    (compteur_id, consommation_id, date_releve)
                 VALUES (?, ?, ?)'
            );

            foreach ($readings as [$date, $value]) {
                $readingExists->execute([(int) $meterId, $date]);
                if ($readingExists->fetchColumn() !== false) {
                    continue;
                }

                $consumptionInsert->execute([$value]);
                $consumptionId = $db->lastInsertId();
                if ($consumptionId === '0') {
                    throw new RuntimeException('Unable to retrieve a demo consumption record.');
                }

                $readingInsert->execute([(int) $meterId, (int) $consumptionId, $date]);
            }

            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }
}
