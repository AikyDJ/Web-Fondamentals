<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Command\SeedCommand;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

class SeedCommandTest extends TestCase
{
    public function testSeedCreatesSchemaAndDemoDataIdempotently(): void
    {
        $db = DatabaseFactory::create(new Config([
            'database' => [
                'driver' => 'sqlite',
                'file_path' => ':memory:',
            ],
        ]));
        $this->assertInstanceOf(SimplePdo::class, $db);

        SeedCommand::seed($db);
        SeedCommand::seed($db);

        $this->assertSame(1, (int) $db->fetchField('SELECT COUNT(*) FROM users'));
        $this->assertSame(1, (int) $db->fetchField('SELECT COUNT(*) FROM compteur'));
        $this->assertSame(2, (int) $db->fetchField('SELECT COUNT(*) FROM consommation'));
        $this->assertSame(2, (int) $db->fetchField('SELECT COUNT(*) FROM releve_consommation'));

        $user = $db->fetchRow('SELECT email, role, is_active FROM users');
        $this->assertNotNull($user);
        $userData = $user->getData();
        $this->assertSame('demo@jirama.test', $userData['email']);
        $this->assertSame('user', $userData['role']);
        $this->assertSame(0, (int) $userData['is_active']);

        $firstReading = $db->fetchRow(
            'SELECT c.valeur_kwh
             FROM releve_consommation r
             JOIN consommation c ON c.id = r.consommation_id
             WHERE r.date_releve = ?',
            ['2026-12-01']
        );
        $this->assertNotNull($firstReading);
        $this->assertSame(128.5, (float) $firstReading->getData()['valeur_kwh']);

        $secondReading = $db->fetchRow(
            'SELECT c.valeur_kwh
             FROM releve_consommation r
             JOIN consommation c ON c.id = r.consommation_id
             WHERE r.date_releve = ?',
            ['2026-12-07']
        );
        $this->assertNotNull($secondReading);
        $this->assertSame(134.2, (float) $secondReading->getData()['valeur_kwh']);
    }

    public function testSeedIsIdempotentWithAnExistingMeterTableWithoutUniqueConstraint(): void
    {
        $db = DatabaseFactory::create(new Config([
            'database' => [
                'driver' => 'sqlite',
                'file_path' => ':memory:',
            ],
        ]));
        $db->exec(
            "CREATE TABLE users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                email TEXT NOT NULL UNIQUE COLLATE NOCASE,
                password_hash TEXT NOT NULL,
                role TEXT NOT NULL DEFAULT 'etudiant'
                    CHECK (role IN ('admin', 'user', 'gestionnaire')),
                is_active INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
                login_attempts INTEGER NOT NULL DEFAULT 0,
                locked_until TEXT DEFAULT NULL,
                last_login_at TEXT DEFAULT NULL,
                created_at TEXT NOT NULL DEFAULT 'now',
                updated_at TEXT NOT NULL DEFAULT 'now'
            )"
        );
        $db->exec(
            'CREATE TABLE compteur (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                num_serie INTEGER NOT NULL
            )'
        );

        SeedCommand::seed($db);
        SeedCommand::seed($db);

        $this->assertSame(1, (int) $db->fetchField('SELECT COUNT(*) FROM users'));
        $this->assertSame(1, (int) $db->fetchField('SELECT COUNT(*) FROM compteur'));
        $this->assertSame(2, (int) $db->fetchField('SELECT COUNT(*) FROM releve_consommation'));
    }
}
