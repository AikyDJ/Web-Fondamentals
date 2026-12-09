<?php

declare(strict_types=1);

namespace App\service\Auth;

/**
 * Résultat d'une tentative de connexion.
 *
 * Permet au contrôleur de distinguer un échec d'identifiants d'un blocage
 * anti-brute-force, sans exposer le détail côté utilisateur.
 */
final class LoginResult
{
    public const SUCCESS = 'success';
    public const INVALID = 'invalid';
    public const BLOCKED = 'blocked';

    /** @var string */
    private $status;

    /** @var int|null */
    private $userId;

    /** @var int */
    private $remainingAttempts;

    private function __construct(string $status, ?int $userId, int $remainingAttempts)
    {
        $this->status = $status;
        $this->userId = $userId;
        $this->remainingAttempts = $remainingAttempts;
    }

    public static function success(int $userId): self
    {
        return new self(self::SUCCESS, $userId, 0);
    }

    public static function invalid(int $remainingAttempts): self
    {
        return new self(self::INVALID, null, $remainingAttempts);
    }

    public static function blocked(): self
    {
        return new self(self::BLOCKED, null, 0);
    }

    public function isSuccess(): bool
    {
        return $this->status === self::SUCCESS;
    }

    public function isBlocked(): bool
    {
        return $this->status === self::BLOCKED;
    }

    public function status(): string
    {
        return $this->status;
    }

    public function userId(): ?int
    {
        return $this->userId;
    }

    public function remainingAttempts(): int
    {
        return $this->remainingAttempts;
    }
}
