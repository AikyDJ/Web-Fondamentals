<?php

declare(strict_types=1);

namespace App\Services;

use App\repository\ClientRepository;
use PDOException;

/**
 * Business rules for clients.
 *
 * This service holds validation and orchestration only. Every SQL query is
 * delegated to {@see ClientRepository}; it does not touch the database directly.
 */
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
     * @param array<string, mixed> $data
     * @return array{ok:bool, errors:array<string,string>, values:array<string,string>, id?:int}
     */
    public function createClient(array $data): array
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
            return ['ok' => false, 'errors' => $errors, 'values' => $values];
        }

        [$nom, $prenom] = $this->splitNomComplet($values['nom_complet']);

        try {
            $clientId = $this->clients->createWithUser([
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
            if (stripos($message, 'UNIQUE') !== false && stripos($message, 'email') !== false) {
                $errors['email'] = 'Cet e-mail est déjà utilisé.';

                return ['ok' => false, 'errors' => $errors, 'values' => $values];
            }
            if (stripos($message, 'UNIQUE') !== false && stripos($message, 'telephone') !== false) {
                $errors['telephone'] = 'Ce numéro de téléphone est déjà utilisé.';

                return ['ok' => false, 'errors' => $errors, 'values' => $values];
            }

            throw $e;
        }

        return ['ok' => true, 'errors' => [], 'values' => $values, 'id' => $clientId];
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
            $errors['email'] = 'Cet e-mail est déjà utilisé.';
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
            $errors['telephone'] = 'Ce numéro de téléphone est déjà utilisé.';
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
