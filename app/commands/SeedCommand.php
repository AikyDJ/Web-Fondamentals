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
 * The table structure lives in script/seed.sql; this command reads it and
 * then inserts the demo rows (test users, client, meter and readings).
 *
 * Usage: php runway seed
 */
class SeedCommand extends AbstractBaseCommand
{
    /**
     * Schema that the seeder rebuilds, relative to the project root.
     */
    private const SEED_SQL_FILE = '/script/seed.sql';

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
        self::applySeedSql($db, self::loadSeedSql());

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

            $meterTypeId = $db->fetchField(
                'SELECT id FROM type_compteur WHERE lib = ?',
                ['Electricite']
            );
            if ($meterTypeId === false || $meterTypeId === null) {
                throw new RuntimeException('Unable to find the demo meter type.');
            }

            $meterInsert = $db->prepare(
                'INSERT INTO compteur (user_id, num_serie, type_compteur_id)
                 VALUES (?, ?, ?)'
            );
            $meterInsert->execute([(int) $userId, 74001234, (int) $meterTypeId]);
            $meterId = $db->fetchField(
                'SELECT id FROM compteur WHERE num_serie = ?',
                [74001234]
            );
            if ($meterId === false || $meterId === null) {
                throw new RuntimeException('Unable to find the demo meter after inserting it.');
            }

            $readings = [
                ['2026-12-01', 128],
                ['2026-12-07', 134],
            ];
            $readingInsert = $db->prepare(
                'INSERT INTO releve_consommation (compteur_id, valeur_cons, date_releve)
                 VALUES (?, ?, ?)'
            );

            foreach ($readings as [$date, $value]) {
                $readingInsert->execute([(int) $meterId, $value, $date]);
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
     * Read the canonical Jirama schema from script/seed.sql.
     */
    private static function loadSeedSql(): string
    {
        $path = dirname(__DIR__, 2) . self::SEED_SQL_FILE;
        $sql = file_get_contents($path);
        if ($sql === false || trim($sql) === '') {
            throw new RuntimeException('Unable to read the seed SQL file: ' . $path);
        }

        return $sql;
    }

    /**
     * Drop/recreate the Jirama tables using the statements from script/seed.sql.
     */
    private static function applySeedSql(SimplePdo $db, string $sql): void
    {
        foreach (self::splitSql($sql) as $statement) {
            $db->exec($statement);
        }
    }

    /**
     * Split a multi-statement SQL file into individual executable statements.
     *
     * @return array<int,string>
     */
    private static function splitSql(string $sql): array
    {
        // Strip full-line `--` comments before splitting on statement boundaries.
        $lines = preg_split('/\R/u', $sql);
        $cleaned = [];
        if ($lines !== false) {
            foreach ($lines as $line) {
                if (strpos(ltrim($line), '--') === 0) {
                    continue;
                }
                $cleaned[] = $line;
            }
        }

        $parts = preg_split('/;\s*[\r\n]+/u', implode("\n", $cleaned));
        $statements = [];
        if ($parts !== false) {
            foreach ($parts as $part) {
                $part = trim($part);
                if ($part !== '') {
                    $statements[] = $part;
                }
            }
        }

        return $statements;
    }
}
