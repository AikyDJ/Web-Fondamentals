<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\service\Auth\Auth;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use App\repository\UserRepository;
use flight\database\SimplePdo;
use flight\Session;
use PHPUnit\Framework\TestCase;

class AuthTest extends TestCase
{
    /** @var SimplePdo */
    private $db;

    /** @var Session */
    private $session;

    protected function setUp(): void
    {
        $this->db = DatabaseFactory::create(new Config([
            'database' => [
                'driver' => 'sqlite',
                'file_path' => ':memory:',
            ],
        ]));

        $schemaPath = dirname(__DIR__, 2) . '/script/Jirama-7-12-2026.sql';
        $schema = file_get_contents($schemaPath);
        $this->assertNotFalse($schema, 'Unable to read the Jirama schema.');
        $this->db->exec((string) $schema);

        $this->session = new Session([
            'test_mode' => true,
            'start_session' => false,
        ]);
    }

    private function makeAuth(): Auth
    {
        return new Auth(new UserRepository($this->db), $this->session);
    }

    private function insertUser(string $email, string $password, int $isActive = 1): int
    {
        $request = $this->db->prepare(
            'INSERT INTO users (email, password_hash, is_active) VALUES (?, ?, ?)'
        );
        $request->execute([$email, password_hash($password, PASSWORD_DEFAULT), $isActive]);

        return (int) $this->db->lastInsertId();
    }

    public function testLoginOpensSessionForValidCredentials(): void
    {
        $userId = $this->insertUser('alice@example.test', 'secret');
        $auth = $this->makeAuth();

        $this->assertSame($userId, $auth->login('alice@example.test', 'secret'));
        $this->assertSame($userId, $auth->id());
        $this->assertTrue($auth->check());
    }

    public function testLoginRejectsWrongPassword(): void
    {
        $this->insertUser('bob@example.test', 'secret');
        $auth = $this->makeAuth();

        $this->assertNull($auth->login('bob@example.test', 'wrong'));
        $this->assertNull($auth->id());
        $this->assertFalse($auth->check());
    }

    public function testLoginRejectsUnknownEmail(): void
    {
        $auth = $this->makeAuth();

        $this->assertNull($auth->login('nobody@example.test', 'secret'));
    }

    public function testLoginRejectsInactiveUser(): void
    {
        $this->insertUser('carol@example.test', 'secret', 0);
        $auth = $this->makeAuth();

        $this->assertNull($auth->login('carol@example.test', 'secret'));
        $this->assertFalse($auth->check());
    }

    public function testLogoutClearsSession(): void
    {
        $this->insertUser('dave@example.test', 'secret');
        $auth = $this->makeAuth();

        $this->assertNotNull($auth->login('dave@example.test', 'secret'));

        $auth->logout();

        $this->assertNull($auth->id());
        $this->assertFalse($auth->check());
    }
}
