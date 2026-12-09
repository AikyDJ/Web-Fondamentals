<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\repository\LoginAttemptRepository;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

class LoginAttemptRepositoryTest extends TestCase
{
    /** @var SimplePdo */
    private $db;

    /** @var LoginAttemptRepository */
    private $repository;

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

        $this->repository = new LoginAttemptRepository($this->db);
    }

    public function testRecordFailureIncrementsAndFindByIpHydrates(): void
    {
        $this->assertNull($this->repository->findByIp('198.51.100.1'));

        $this->assertSame(1, $this->repository->recordFailure('198.51.100.1'));
        $this->assertSame(2, $this->repository->recordFailure('198.51.100.1'));

        $attempt = $this->repository->findByIp('198.51.100.1');
        $this->assertNotNull($attempt);
        $this->assertSame('198.51.100.1', $attempt->ip_address);
        $this->assertSame(2, (int) $attempt->attempts);
        $this->assertNotSame('', (string) $attempt->last_attempt_at);
    }

    public function testClearRemovesTheIpRow(): void
    {
        $this->repository->recordFailure('198.51.100.2');

        $this->repository->clear('198.51.100.2');

        $this->assertNull($this->repository->findByIp('198.51.100.2'));
    }

    public function testExpiredRowsArePurgedAndCountRestartsAtOne(): void
    {
        $this->db->prepare(
            "INSERT INTO login_attempt (ip_address, attempts, last_attempt_at)
             VALUES (?, ?, datetime('now', '-2 days'))"
        )->execute(['198.51.100.3', 5]);

        $this->assertNull($this->repository->findByIp('198.51.100.3'));
        $this->assertSame(1, $this->repository->recordFailure('198.51.100.3'));
    }

    public function testPurgeExpiredRemovesOnlyOldRows(): void
    {
        $this->db->prepare(
            "INSERT INTO login_attempt (ip_address, attempts, last_attempt_at)
             VALUES (?, ?, datetime('now', '-2 days'))"
        )->execute(['198.51.100.4', 3]);
        $this->repository->recordFailure('198.51.100.5');

        $this->repository->purgeExpired();

        $this->assertSame(
            0,
            (int) $this->db->fetchField(
                'SELECT COUNT(*) FROM login_attempt WHERE ip_address = ?',
                ['198.51.100.4']
            )
        );
        $this->assertSame(
            1,
            (int) $this->db->fetchField(
                'SELECT COUNT(*) FROM login_attempt WHERE ip_address = ?',
                ['198.51.100.5']
            )
        );
    }
}
