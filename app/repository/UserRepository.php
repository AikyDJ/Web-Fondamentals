<?php

declare(strict_types= 1);

namespace App\repository;
use App\Model\User;
use PDO;

final  readonly Class UserRepository {

    public function __construct(private PDO $pdo){
    }

    public function findById(int $id): ?User
    {
        $request = $this->pdo->prepare('SELECT id, email FROM users WHERE id = :id LIMIT 1');
        $request->execute(['id' => $id]);
        $row = $request->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            throw new \Exception('Aucune Valeur trouver  UserRepository.findById(int $id)');
        }
        $user = new User($this->pdo);
        $user->id = (int) $row['id'];
        $user->email = (string) $row['email'];
        return $user;
    }

    public function findByEmail(string $email): ?User
    {
        $request = $this->pdo->prepare('SELECT id, email FROM users WHERE email = :email LIMIT 1');
        $request->execute(['email' => $email]);
        $row = $request->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            throw new \Exception('Aucune Valeur trouver  UserRepository.findByEmail(string $email)');
        }
        $user = new User($this->pdo);
        $user->id = (int) $row['id'];
        $user->email = (string) $row['email'];
        return $user;
    }

    /**
     * Charge uniquement les champs nécessaires à l'authentification.
     * Retourne null si l'email est inconnu (pas d'exception : le login doit
     * simplement refuser les identifiants).
     */
    public function findCredentialsByEmail(string $email): ?User
    {
        $request = $this->pdo->prepare('SELECT id, email, password_hash, is_active FROM users WHERE email = :email LIMIT 1');
        $request->execute(['email' => $email]);
        $row = $request->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return null;
        }
        $user = new User($this->pdo);
        $user->id = (int) $row['id'];
        $user->email = (string) $row['email'];
        $user->password_hash = (string) $row['password_hash'];
        $user->is_active = (int) $row['is_active'];
        return $user;
    }

    /** @return list<User> */
    public function findAll(): array
    {
        $request = $this->pdo->prepare('SELECT * FROM users ORDER BY id');
        $request->execute();
        $rows = $request->fetchAll(PDO::FETCH_ASSOC);
        $users = [];
        foreach ($rows as $row) {
            $user = new User($this->pdo);
            $user->id = (int) $row['id'];
            $user->email = (string) $row['email'];
            $users[] = $user;
        }
        return $users;
    }

    public function create(string $email, string $passwordHash, string $role): int
    {
        $request = $this->pdo->prepare('INSERT INTO users (email, password_hash, role) VALUES (:email, :password_hash, :role)');
        $request->execute([
            'email' => $email,
            'password_hash' => $passwordHash,
            'role' => $role,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function updatePassword(int $id, string $passwordHash): void
    {
        $request = $this->pdo->prepare('UPDATE users SET password_hash = :password_hash WHERE id = :id');
        $request->execute([
            'id' => $id,
            'password_hash' => $passwordHash,
        ]);
    }

    public function setIsActive(int $id, bool $isActive): void
    {
        $request = $this->pdo->prepare('UPDATE users SET is_active = :is_active WHERE id = :id');
        $request->execute([
            'id' => $id,
            'is_active' => $isActive ? 1 : 0,
        ]);
    }

    public function incrementLoginAttempts(int $id): void
    {
        $request = $this->pdo->prepare('UPDATE users SET login_attempts = login_attempts + 1 WHERE id = :id');
        $request->execute(['id' => $id]);
    }

    public function resetLoginAttempts(int $id): void
    {
        $request = $this->pdo->prepare('UPDATE users SET login_attempts = 0 WHERE id = :id');
        $request->execute(['id' => $id]);
    }

    public function setLockedUntil(int $id, ?string $lockedUntil): void
    {
        $request = $this->pdo->prepare('UPDATE users SET locked_until = :locked_until WHERE id = :id');
        $request->execute([
            'id' => $id,
            'locked_until' => $lockedUntil,
        ]);
    }

    public function updateLastLoginAt(int $id): void
    {
        $request = $this->pdo->prepare("UPDATE users SET last_login_at = datetime('now', 'localtime') WHERE id = :id");
        $request->execute(['id' => $id]);
    }

    public function delete(int $id): void
    {
        $request = $this->pdo->prepare('DELETE FROM users WHERE id = :id');
        $request->execute(['id' => $id]);
    }
}
