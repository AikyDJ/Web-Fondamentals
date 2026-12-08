<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Compteur;
use App\Model\Consommation;
use App\Model\ReleveConsommation;
use App\Model\User;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use PHPUnit\Framework\TestCase;

class JiramaModelsTest extends TestCase
{
    public function testModelsQueryTheirTablesFromTheJiramaSchema(): void
    {
        $db = DatabaseFactory::create(new Config([
            'database' => [
                'driver' => 'sqlite',
                'file_path' => ':memory:',
            ],
        ]));

        $schemaPath = dirname(__DIR__, 2) . '/script/Jirama-7-12-2026.sql';
        $schema = file_get_contents($schemaPath);
        $this->assertNotFalse($schema, 'Unable to read the Jirama schema.');
        $db->exec($schema);

        $userInsert = $db->prepare(
            "INSERT INTO users (email, password_hash, role) VALUES (?, ?, 'user')"
        );
        $userInsert->execute(['model-test@example.test', password_hash('test-password', PASSWORD_DEFAULT)]);

        $meterInsert = $db->prepare(
            'INSERT INTO compteur (user_id, num_serie) VALUES (?, ?)'
        );
        $meterInsert->execute([1, 123456]);

        $consumptionInsert = $db->prepare(
            'INSERT INTO consommation (valeur_kwh) VALUES (?)'
        );
        $consumptionInsert->execute([42.5]);

        $readingInsert = $db->prepare(
            'INSERT INTO releve_consommation
                (compteur_id, consommation_id, date_releve)
             VALUES (?, ?, ?)'
        );
        $readingInsert->execute([1, 1, '2026-12-07']);

        $users = (new User($db))->findAll();
        $meters = (new Compteur($db))->findAll();
        $consumptions = (new Consommation($db))->findAll();
        $readings = (new ReleveConsommation($db))->findAll();

        $this->assertCount(1, $users);
        $this->assertSame('model-test@example.test', $users[0]->getData()['email']);
        $this->assertCount(1, $meters);
        $this->assertSame(123456, (int) $meters[0]->getData()['num_serie']);
        $this->assertCount(1, $consumptions);
        $this->assertSame(42.5, (float) $consumptions[0]->getData()['valeur_kwh']);
        $this->assertCount(1, $readings);
        $this->assertSame('2026-12-07', $readings[0]->getData()['date_releve']);
    }
}
