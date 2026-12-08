<?php

declare(strict_types=1);

namespace App\Services;

use flight\database\SimplePdo;
use flight\Engine;
use PDO;
use RuntimeException;

class ClientService
{
    /** @var Engine */
    private $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    /**
     * List clients with their user/account details.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listClients(): array
    {
        $db = $this->resolveDb();
        if (!$db instanceof SimplePdo) {
            throw new RuntimeException('Database is not configured.');
        }

        $query = "SELECT
            c.id,
            c.nom,
            c.prenom,
            c.adresse,
            u.role,
            u.is_active,
            u.last_login_at,
            c.email,
            c.telephone
        FROM client c
        JOIN users u ON c.id_user = u.id
        ORDER BY c.nom ASC, c.prenom ASC";

        $stmt = $db->prepare($query);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);

    }

    /**
     * @return array<string, mixed>|null
     */
    public function getClientById(int $id): ?array
    {
        $db = $this->resolveDb();
        if (!$db instanceof SimplePdo) {
            throw new RuntimeException('Database is not configured.');
        }

        $query = "SELECT
            c.id,
            c.id_user,
            c.nom,
            c.prenom,
            c.adresse,
            u.role,
            u.is_active,
            u.last_login_at,
            c.email,
            c.telephone,
            c.created_at,
            c.updated_at
        FROM client c
        JOIN users u ON c.id_user = u.id
        WHERE c.id = :id";

        $stmt = $db->prepare($query);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    private function resolveDb(): ?SimplePdo
    {
        try {
            $db = $this->app->get('db');
        } catch (\Throwable $e) {
            $db = null;
        }

        return $db instanceof SimplePdo ? $db : null;
    }
}
