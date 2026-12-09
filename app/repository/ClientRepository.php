<?php

declare(strict_types=1);

namespace App\repository;

use PDO;
use RuntimeException;
use Throwable;

/**
 * Data access for the `client` table and the user account it belongs to.
 *
 * All SQL for clients lives here so {@see \App\Services\ClientService} can
 * focus on validation and orchestration.
 */
final class ClientRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /**
     * List clients joined with their linked user account.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findAllWithUser(): array
    {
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

        $stmt = $this->pdo->prepare($query);
        $stmt->execute();

        /** @var array<int, array<string, mixed>> $rows */
        return $stmt->fetchAll(PDO::FETCH_ASSOC);

    }

    /**
     * Fetch one client joined with its linked user account.
     *
     * @return array<string, mixed>|null
     */
    public function findByIdWithUser(int $id): ?array
    {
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

        $stmt = $this->pdo->prepare($query);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        /** @var array<string, mixed>|false $row */
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    public function emailExists(string $email): bool
    {
        $stmt = $this->pdo->prepare('SELECT id FROM client WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);

        return $stmt->fetch(PDO::FETCH_ASSOC) !== false;
    }

    public function telephoneExists(string $telephone): bool
    {
        $stmt = $this->pdo->prepare('SELECT id FROM client WHERE telephone = :telephone LIMIT 1');
        $stmt->execute(['telephone' => $telephone]);

        return $stmt->fetch(PDO::FETCH_ASSOC) !== false;
    }

    /**
     * Create an inactive user account and its linked client row atomically.
     *
     * @param array{
     *     email:string,
     *     password_hash:string,
     *     role:string,
     *     nom:string,
     *     prenom:string,
     *     adresse:string,
     *     telephone:string
     * } $data
     *
     * @throws Throwable when the transaction fails (rolled back first)
     */
    public function createWithUser(array $data): int
    {
        $this->pdo->beginTransaction();

        try {
            $userStmt = $this->pdo->prepare(
                'INSERT INTO users (email, password_hash, role, is_active)
                 VALUES (:email, :password_hash, :role, 0)'
            );
            $userStmt->execute([
                ':email' => $data['email'],
                ':password_hash' => $data['password_hash'],
                ':role' => $data['role'],
            ]);

            $userId = (int) $this->pdo->lastInsertId();
            if ($userId <= 0) {
                throw new RuntimeException('Unable to create the user account.');
            }

            $clientStmt = $this->pdo->prepare(
                'INSERT INTO client (id_user, nom, prenom, adresse, email, telephone)
                 VALUES (:id_user, :nom, :prenom, :adresse, :email, :telephone)'
            );
            $clientStmt->execute([
                ':id_user' => $userId,
                ':nom' => $data['nom'],
                ':prenom' => $data['prenom'],
                ':adresse' => $data['adresse'],
                ':email' => $data['email'],
                ':telephone' => $data['telephone'],
            ]);

            $clientId = (int) $this->pdo->lastInsertId();
            $this->pdo->commit();

            return $clientId;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }
}
