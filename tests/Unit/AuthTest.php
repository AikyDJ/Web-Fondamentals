<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\repository\LoginAttemptRepository;
use App\repository\UserRepository;
use App\service\Auth\Auth;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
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
        return new Auth(
            new UserRepository($this->db),
            new LoginAttemptRepository($this->db),
            $this->session
        );
    }

    private function insertUser(string $email, string $password, int $isActive = 1): int
    {
        $request = $this->db->prepare(
            'INSERT INTO users (email, password_hash, is_active) VALUES (?, ?, ?)'
        );
        $request->execute([$email, password_hash($password, PASSWORD_DEFAULT), $isActive]);

        return (int) $this->db->lastInsertId();
    }

    private function attemptsFor(string $ip): int
    {
        $value = $this->db->fetchField(
            'SELECT attempts FROM login_attempt WHERE ip_address = ?',
            [$ip]
        );

        return $value === false || $value === null ? 0 : (int) $value;
    }

    public function testLoginOpensSessionForValidCredentials(): void
    {
        $userId = $this->insertUser('alice@example.test', 'secret');
        $auth = $this->makeAuth();

        $result = $auth->attempt('alice@example.test', 'secret', '192.0.2.10');

        $this->assertTrue($result->isSuccess());
        $this->assertSame($userId, $result->userId());
        $this->assertSame($userId, $auth->id());
        $this->assertTrue($auth->check());
        $this->assertSame(0, $this->attemptsFor('192.0.2.10'));
    }

    public function testLoginRejectsWrongPasswordAndCountsTheIp(): void
    {
        $this->insertUser('bob@example.test', 'secret');
        $auth = $this->makeAuth();

        $result = $auth->attempt('bob@example.test', 'wrong', '192.0.2.11');

        $this->assertFalse($result->isSuccess());
        $this->assertFalse($result->isBlocked());
        $this->assertSame(4, $result->remainingAttempts());
        $this->assertSame(1, $this->attemptsFor('192.0.2.11'));
        $this->assertNull($auth->id());
        $this->assertFalse($auth->check());
    }

    public function testLoginRejectsUnknownEmail(): void
    {
        $auth = $this->makeAuth();

        $result = $auth->attempt('nobody@example.test', 'secret', '192.0.2.12');

        $this->assertFalse($result->isSuccess());
        $this->assertSame(4, $result->remainingAttempts());
        $this->assertSame(1, $this->attemptsFor('192.0.2.12'));
    }

    public function testLoginRejectsInactiveUserAndCountsTheAttempt(): void
    {
        $this->insertUser('carol@example.test', 'secret', 0);
        $auth = $this->makeAuth();

        $result = $auth->attempt('carol@example.test', 'secret', '192.0.2.13');

        $this->assertFalse($result->isSuccess());
        $this->assertSame(1, $this->attemptsFor('192.0.2.13'));
        $this->assertFalse($auth->check());
    }

    public function testIpIsBlockedAfterFiveFailedAttemptsEvenWithGoodPassword(): void
    {
        $this->insertUser('dave@example.test', 'secret');
        $auth = $this->makeAuth();
        $ip = '192.0.2.14';

        for ($i = 1; $i <= 4; $i++) {
            $result = $auth->attempt('dave@example.test', 'wrong', $ip);
            $this->assertFalse($result->isBlocked());
            $this->assertSame(5 - $i, $result->remainingAttempts());
        }

        $fifth = $auth->attempt('dave@example.test', 'wrong', $ip);
        $this->assertTrue($fifth->isBlocked());
        $this->assertSame(Auth::MAX_ATTEMPTS, $this->attemptsFor($ip));

        // Même avec le bon mot de passe, l'IP reste bloquée.
        $blocked = $auth->attempt('dave@example.test', 'secret', $ip);
        $this->assertTrue($blocked->isBlocked());
        $this->assertNull($auth->id());

        // Une autre IP n'est pas affectée.
        $otherIp = $auth->attempt('dave@example.test', 'secret', '192.0.2.15');
        $this->assertTrue($otherIp->isSuccess());
    }

    public function testSuccessfulLoginClearsPreviousFailuresForIp(): void
    {
        $this->insertUser('erin@example.test', 'secret');
        $auth = $this->makeAuth();
        $ip = '192.0.2.16';

        $auth->attempt('erin@example.test', 'wrong', $ip);
        $auth->attempt('erin@example.test', 'wrong', $ip);
        $auth->attempt('erin@example.test', 'wrong', $ip);
        $this->assertSame(3, $this->attemptsFor($ip));

        $result = $auth->attempt('erin@example.test', 'secret', $ip);
        $this->assertTrue($result->isSuccess());
        $this->assertSame(0, $this->attemptsFor($ip));

        // Le compteur repart de zéro après un succès.
        $next = $auth->attempt('erin@example.test', 'wrong', $ip);
        $this->assertSame(4, $next->remainingAttempts());
    }

    public function testExpiredAttemptsArePurgedBeforeCounting(): void
    {
        $this->insertUser('frank@example.test', 'secret');
        $auth = $this->makeAuth();
        $ip = '192.0.2.17';

        $this->db->prepare(
            "INSERT INTO login_attempt (ip_address, attempts, last_attempt_at)
             VALUES (?, ?, datetime('now', '-2 days'))"
        )->execute([$ip, Auth::MAX_ATTEMPTS]);

        $result = $auth->attempt('frank@example.test', 'wrong', $ip);

        $this->assertFalse($result->isBlocked());
        $this->assertSame(4, $result->remainingAttempts());
        $this->assertSame(1, $this->attemptsFor($ip));
    }

    public function testLogoutClearsSession(): void
    {
        $this->insertUser('grace@example.test', 'secret');
        $auth = $this->makeAuth();

        $this->assertNotNull($auth->login('grace@example.test', 'secret', '192.0.2.18'));

        $auth->logout();

        $this->assertNull($auth->id());
        $this->assertFalse($auth->check());
    }
}
