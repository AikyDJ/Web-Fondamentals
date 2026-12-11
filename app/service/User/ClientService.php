<?php

declare(strict_types=1);

namespace App\service\User;

use App\Exceptions\ValidationException;
use App\repository\ClientRepository;
use PDOException;
use Throwable;

/**
 * Business rules for clients.
 *
 * This service holds validation and orchestration only. Every SQL query is
 * delegated to {@see ClientRepository}; it does not touch the database directly.
 */

const ERROR_EMAIL_ALREADY_EXISTS = 'Cet e-mail est déjà utilisé.';
const ERROR_TELEPHONE_ALREADY_EXISTS = 'Ce numéro de téléphone est déjà utilisé.';
    
class ClientService
{
    public function __construct(private ClientRepository $clients)
    {
    }

    /**
     * List clients with their user/account details.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listClients(?int $page = 1, int $perPage = 20): array
    {
        return $this->clients->findAllWithUser($page, $perPage);
    }

    public function totalPages(int $perPage = 20): int
    {
        $total = $this->clients->countAll();

        return max(1, (int) ceil($total / max(1, $perPage)));
    }

    public function getTotalClients(): int
    {
        return $this->clients->countAll();
    }
    /**
     * @return array<string, mixed>|null
     */
    public function getClientById(int $id): ?array
    {
        return $this->clients->findByIdWithUser($id);
    }

    /**
     * Validate and create a client + linked user account.
     *
     * The repository wraps both inserts in a transaction, so any failure
     * (including a database constraint) rolls the whole creation back.
     *
     * @param array<string, mixed> $data
     * @return int The new client id.
     *
     * @throws ValidationException When the submitted values are invalid.
     * @throws PDOException When the database rejects the insert for another reason.
     */
    public function createClient(array $data): int
    {
        $values = $this->normalizeClientData($data);

        $errors = $this->validateClient($values);
        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        try {
            return $this->clients->createWithUser([
                'email' => $values['email'],
                'password_hash' => password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT),
                'role' => $values['role'],
                'nom' => $values['nom'],
                'prenom' => $values['prenom'],
                'adresse' => $values['adresse'],
                'telephone' => $values['telephone'],
            ]);
        } catch (PDOException $e) {
            throw $this->databaseException($e);
        }
    }

    /**
     * Validate and update a client + linked user account.
     *
     * @param array<string, mixed> $data
     *
     * @throws ValidationException When the client is missing or the values are invalid.
     * @throws PDOException When the database rejects the update for another reason.
     */
    public function updateClient(int $id, array $data): void
    {
        if ($this->clients->findByIdWithUser($id) === null) {
            throw new ValidationException(['client' => 'Client introuvable.']);
        }

        $values = $this->normalizeClientData($data);

        $errors = $this->validateClient($values, $id);
        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        try {
            $this->clients->updateWithUser($id, [
                'email' => $values['email'],
                'role' => $values['role'],
                'nom' => $values['nom'],
                'prenom' => $values['prenom'],
                'adresse' => $values['adresse'],
                'telephone' => $values['telephone'],
            ]);
        } catch (PDOException $e) {
            throw $this->databaseException($e);
        }
    }

    /**
     * Delete a client and its linked user account.
     *
     * @throws ValidationException When the client does not exist.
     * @throws PDOException When the database rejects the deletion.
     */
    public function deleteClient(int $id): void
    {
        if ($this->clients->findByIdWithUser($id) === null) {
            throw new ValidationException(['client' => 'Client introuvable.']);
        }

        try {
            $this->clients->deleteWithUser($id);
        } catch (PDOException $e) {
            throw $this->databaseException($e);
        }
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    private function normalizeClientData(array $data): array
    {
        return [
            'nom' => trim((string) ($data['nom'] ?? '')),
            'prenom' => trim((string) ($data['prenom'] ?? '')),
            'email' => trim((string) ($data['email'] ?? '')),
            'role' => trim((string) ($data['role'] ?? '')),
            'telephone' => trim((string) ($data['telephone'] ?? '')),
            'adresse' => trim((string) ($data['adresse'] ?? '')),
        ];
    }

    /**
     * @param array<string, string> $values
     * @return array<string, string>
     */
    private function validateClient(array $values, ?int $clientId = null): array
    {
        $errors = [];

        if ($values['nom'] === '') {
            $errors['nom'] = 'Le nom est requis.';
        }

        if ($values['prenom'] === '') {
            $errors['prenom'] = 'Le prénom est requis.';
        }

        if ($values['email'] === '') {
            $errors['email'] = 'L\'adresse e-mail est requise.';
        } elseif (filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'L\'adresse e-mail est invalide.';
        } elseif ($this->clients->emailExists($values['email'], $clientId)) {
            $errors['email'] = ERROR_EMAIL_ALREADY_EXISTS;
        }

        $allowedRoles = ['admin', 'user', 'gestionnaire'];
        if ($values['role'] === '') {
            $errors['role'] = 'Le rôle est requis.';
        } elseif (!in_array($values['role'], $allowedRoles, true)) {
            $errors['role'] = 'Le rôle sélectionné est invalide.';
        }

        if ($values['telephone'] === '') {
            $errors['telephone'] = 'Le téléphone est requis.';
        } elseif ($this->clients->telephoneExists($values['telephone'], $clientId)) {
            $errors['telephone'] = ERROR_TELEPHONE_ALREADY_EXISTS;
        }

        if ($values['adresse'] === '') {
            $errors['adresse'] = 'L\'adresse est requise.';
        }

        return $errors;
    }

    /**
     * Convert unique-constraint failures into field-level validation errors.
     * Anything else is returned unchanged.
     */
    private function databaseException(PDOException $e): Throwable
    {
        $message = $e->getMessage();
        $isDuplicate = stripos($message, 'UNIQUE') !== false
            || stripos($message, 'duplicate') !== false;

        if ($isDuplicate) {
            if (stripos($message, 'email') !== false) {
                return new ValidationException(
                    ['email' => ERROR_EMAIL_ALREADY_EXISTS],
                    ERROR_EMAIL_ALREADY_EXISTS,
                    $e
                );
            }

            if (stripos($message, 'telephone') !== false) {
                return new ValidationException(
                    ['telephone' => ERROR_TELEPHONE_ALREADY_EXISTS],
                    ERROR_TELEPHONE_ALREADY_EXISTS,
                    $e
                );
            }
        }

        return $e;
    }
}
