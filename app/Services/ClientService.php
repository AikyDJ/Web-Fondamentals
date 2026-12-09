<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ValidationException;
use App\repository\ClientRepository;
use PDOException;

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
    public function listClients(): array
    {
        return $this->clients->findAllWithUser();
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
        $values = [
            'nom_complet' => trim((string) ($data['nom_complet'] ?? '')),
            'email' => trim((string) ($data['email'] ?? '')),
            'role' => trim((string) ($data['role'] ?? '')),
            'telephone' => trim((string) ($data['telephone'] ?? '')),
            'adresse' => trim((string) ($data['adresse'] ?? '')),
        ];

        $errors = $this->validateClient($values);
        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        [$nom, $prenom] = $this->splitNomComplet($values['nom_complet']);

        try {
            return $this->clients->createWithUser([
                'email' => $values['email'],
                'password_hash' => password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT),
                'role' => $values['role'],
                'nom' => $nom,
                'prenom' => $prenom,
                'adresse' => $values['adresse'],
                'telephone' => $values['telephone'],
            ]);
        } catch (PDOException $e) {
            $message = $e->getMessage();
            if (stripos($message, 'UNIQUE') !== false) {
                if (stripos($message, 'email') !== false) {
                    throw new ValidationException(
                        ['email' => ERROR_EMAIL_ALREADY_EXISTS],
                        ERROR_EMAIL_ALREADY_EXISTS,
                        $e
                    );
                }

                if (stripos($message, 'telephone') !== false) {
                    throw new ValidationException(
                        ['telephone' => ERROR_TELEPHONE_ALREADY_EXISTS],
                        ERROR_TELEPHONE_ALREADY_EXISTS,
                        $e
                    );
                }
            }

            throw $e;
        }
    }

    /**
     * @param array<string, string> $values
     * @return array<string, string>
     */
    private function validateClient(array $values): array
    {
        $errors = [];

        if ($values['nom_complet'] === '') {
            $errors['nom_complet'] = 'Le nom complet est requis.';
        }

        if ($values['email'] === '') {
            $errors['email'] = 'L\'adresse e-mail est requise.';
        } elseif (filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'L\'adresse e-mail est invalide.';
        } elseif ($this->clients->emailExists($values['email'])) {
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
        } elseif ($this->clients->telephoneExists($values['telephone'])) {
            $errors['telephone'] = ERROR_TELEPHONE_ALREADY_EXISTS;
        }

        if ($values['adresse'] === '') {
            $errors['adresse'] = 'L\'adresse est requise.';
        }

        return $errors;
    }

    /**
     * @return array{0:string,1:string}
     */
    private function splitNomComplet(string $nomComplet): array
    {
        $parts = preg_split('/\s+/', trim($nomComplet)) ?: [];
        if (count($parts) <= 1) {
            return [$nomComplet, '-'];
        }

        $nom = array_shift($parts);

        return [$nom ?? $nomComplet, implode(' ', $parts)];
    }
}
