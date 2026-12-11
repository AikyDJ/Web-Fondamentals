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
    public function testSeedCreatesSchemaAndThreeTestUsersIdempotently(): void
    {
        $db = DatabaseFactory::create(new Config([
            'database' => [
                'driver' => 'sqlite',
                'file_path' => ':memory:',
            ],
        ]));
        $this->assertInstanceOf(SimplePdo::class, $db);

        $credentials = SeedCommand::seed($db, 'Test-Password-2026');
        SeedCommand::seed($db, 'Test-Password-2026');

        $this->assertSame(
            [
                'admin@jirama.test',
                'gestionnaire@jirama.test',
                'client@jirama.test',
            ],
            array_keys($credentials)
        );
        $this->assertSame('Test-Password-2026', $credentials['admin@jirama.test']);

        $this->assertSame(3, (int) $db->fetchField('SELECT COUNT(*) FROM users'));
        $this->assertSame(3, (int) $db->fetchField('SELECT COUNT(*) FROM users WHERE is_active = 1'));
        $this->assertSame(1, (int) $db->fetchField('SELECT COUNT(*) FROM compteur'));
        $this->assertSame(2, (int) $db->fetchField('SELECT COUNT(*) FROM consommation'));
        $this->assertSame(2, (int) $db->fetchField('SELECT COUNT(*) FROM releve_consommation'));
        $this->assertSame(0, (int) $db->fetchField('SELECT COUNT(*) FROM login_attempt'));

        $admin = $db->fetchRow(
            'SELECT email, password_hash, role, is_active FROM users WHERE email = ?',
            ['admin@jirama.test']
        );
        $this->assertNotNull($admin);
        $adminData = $admin->getData();
        $this->assertSame('admin', $adminData['role']);
        $this->assertSame(1, (int) $adminData['is_active']);
        $this->assertTrue(password_verify('Test-Password-2026', (string) $adminData['password_hash']));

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

        SeedCommand::seed($db, 'Test-Password-2026');
        SeedCommand::seed($db, 'Test-Password-2026');

        $this->assertSame(3, (int) $db->fetchField('SELECT COUNT(*) FROM users'));
        $this->assertSame(1, (int) $db->fetchField('SELECT COUNT(*) FROM compteur'));
        $this->assertSame(2, (int) $db->fetchField('SELECT COUNT(*) FROM releve_consommation'));
        $this->assertSame(1, (int) $db->fetchField(
            "SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = 'login_attempt'"
        ));
    }
}
