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
     * Comptes de démonstration créés par `php runway seed`.
     * Le mot de passe est commun et fourni par SEED_TEST_PASSWORD, sinon
     * généré aléatoirement et affiché une seule fois par la commande.
     *
     * @var array<int, array{email: string, role: string}>
     */
    private const TEST_USERS = [
        ['email' => 'admin@jirama.test', 'role' => 'admin'],
        ['email' => 'gestionnaire@jirama.test', 'role' => 'gestionnaire'],
        ['email' => 'client@jirama.test', 'role' => 'user'],
    ];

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

            $envPassword = getenv('SEED_TEST_PASSWORD');
            $password = is_string($envPassword) && $envPassword !== '' ? $envPassword : null;
            $credentials = self::seed($db, $password);

            $io->ok('Jirama schema and demo data are ready.', true);
            $io->info('Comptes de test (mot de passe commun) :', true);
            foreach ($credentials as $email => $plainPassword) {
                $io->info(sprintf('  %s / %s', $email, $plainPassword), true);
            }
        } catch (Throwable $e) {
            $io->error($e->getMessage(), true);
        }
    }

    /**
     * Reconstruit le schéma et insère 3 comptes de test actifs.
     *
     * @return array<string,string> email => mot de passe en clair (pour affichage CLI)
     */
    public static function seed(SimplePdo $db, ?string $password = null): array
    {
        self::resetSchema($db);

        $password = $password ?? bin2hex(random_bytes(12));
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $db->beginTransaction();
        try {
            $userInsert = $db->prepare(
                'INSERT INTO users (email, password_hash, role, is_active)
                 VALUES (?, ?, ?, 1)'
            );
            $credentials = [];
            foreach (self::TEST_USERS as $testUser) {
                $userInsert->execute([
                    $testUser['email'],
                    $passwordHash,
                    $testUser['role'],
                ]);
                $credentials[$testUser['email']] = $password;
            }

            $userId = $db->fetchField(
                'SELECT id FROM users WHERE email = ?',
                ['client@jirama.test']
            );
            if ($userId === false || $userId === null) {
                throw new RuntimeException('Unable to find the demo client user after inserting it.');
            }

            $clientInsert = $db->prepare(
                'INSERT INTO client (id_user, nom, prenom, adresse, email, telephone)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $clientInsert->execute([(int) $userId, 'Rakoto', 'Hery', 'Analakely', 'client@jirama.test', '0340000000']);

            $meterInsert = $db->prepare(
                'INSERT INTO compteur (user_id, num_serie) VALUES (?, ?)'
            );
            $meterInsert->execute([(int) $userId, 74001234]);
            $meterId = $db->fetchField(
                'SELECT id FROM compteur WHERE num_serie = ?',
                [74001234]
            );
            if ($meterId === false || $meterId === null) {
                throw new RuntimeException('Unable to find the demo meter after inserting it.');
            }

            $readings = [
                ['2026-12-01', 128.5],
                ['2026-12-07', 134.2],
            ];
            $consumptionInsert = $db->prepare(
                'INSERT INTO consommation (valeur_kwh) VALUES (?)'
            );
            $readingInsert = $db->prepare(
                'INSERT INTO releve_consommation
                    (compteur_id, consommation_id, date_releve)
                 VALUES (?, ?, ?)'
            );

            foreach ($readings as [$date, $value]) {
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

        return $credentials;
    }

    /**
     * Reset Jirama tables so the seeder can rebuild a known-good schema/data set.
     */
    private static function resetSchema(SimplePdo $db): void
    {
        $db->exec('PRAGMA foreign_keys = OFF');
        $db->exec('DROP TABLE IF EXISTS login_attempt');
        $db->exec('DROP TABLE IF EXISTS releve_consommation');
        $db->exec('DROP TABLE IF EXISTS compteur');
        $db->exec('DROP TABLE IF EXISTS consommation');
        $db->exec('DROP TABLE IF EXISTS client');
        $db->exec('DROP TABLE IF EXISTS users');
        $db->exec('PRAGMA foreign_keys = ON');

        $db->exec(
            "CREATE TABLE users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                email TEXT NOT NULL UNIQUE COLLATE NOCASE,
                password_hash TEXT NOT NULL,
                role TEXT NOT NULL DEFAULT 'user'
                    CHECK (role IN ('admin', 'user', 'gestionnaire')),
                is_active INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
                last_login_at TEXT DEFAULT NULL,
                created_at TEXT NOT NULL DEFAULT
                    (strftime('%Y-%m-%d %H:%M:%S', 'now', 'localtime')),
                updated_at TEXT NOT NULL DEFAULT
                    (strftime('%Y-%m-%d %H:%M:%S', 'now', 'localtime'))
            )"
        );
        $db->exec('CREATE INDEX IF NOT EXISTS idx_users_role ON users(role)');
        $db->exec(
            "CREATE TABLE login_attempt (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                ip_address TEXT NOT NULL UNIQUE,
                attempts INTEGER NOT NULL DEFAULT 0 CHECK (attempts >= 0),
                last_attempt_at TEXT NOT NULL DEFAULT
                    (strftime('%Y-%m-%d %H:%M:%S', 'now'))
            )"
        );
        $db->exec(
            'CREATE INDEX IF NOT EXISTS idx_login_attempt_last_attempt_at
                ON login_attempt(last_attempt_at)'
        );
        $db->exec(
            'CREATE TABLE client (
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
            'CREATE TABLE compteur (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                num_serie INTEGER NOT NULL UNIQUE,
                FOREIGN KEY (user_id) REFERENCES users(id)
            )'
        );
        $db->exec(
            'CREATE TABLE consommation (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                valeur_kwh REAL NOT NULL
            )'
        );
        $db->exec(
            'CREATE TABLE releve_consommation (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                compteur_id INTEGER NOT NULL,
                consommation_id INTEGER NOT NULL,
                date_releve DATE NOT NULL,
                FOREIGN KEY (compteur_id) REFERENCES compteur(id),
                FOREIGN KEY (consommation_id) REFERENCES consommation(id),
                UNIQUE (compteur_id, date_releve)
            )'
        );
    }
}
