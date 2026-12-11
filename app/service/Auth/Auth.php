<?php

declare(strict_types=1);

namespace App\service\Auth;

use App\repository\LoginAttemptRepository;
use App\repository\UserRepository;
use flight\Session;

/**
 * Authentification : vérifie les identifiants, ouvre la session et applique
 * la limitation anti-brute-force par adresse IP.
 *
 * Le compteur est porté par LoginAttemptRepository (table login_attempt).
 * Au bout de 5 échecs depuis la même IP, toute tentative est refusée pendant
 * 24 h (la ligne expire automatiquement).
 */
final class Auth
{
    /** Nombre maximal de tentatives échouées par IP sur 24 h. */
    public const MAX_ATTEMPTS = 5;

    /** @var UserRepository */
    private $users;

    /** @var LoginAttemptRepository */
    private $loginAttempts;

    /** @var Session */
    private $session;

    public function __construct(
        UserRepository $users,
        LoginAttemptRepository $loginAttempts,
        Session $session
    ) {
        $this->users = $users;
        $this->loginAttempts = $loginAttempts;
        $this->session = $session;
    }

    /**
     * Tente une connexion et retourne un résultat détaillé.
     *
     * @param string $ip Adresse IP du client (REMOTE_ADDR), jamais l'email.
     */
    public function attempt(string $email, string $password, string $ip): LoginResult
    {
        // Purge des compteurs vieux de plus de 24 h.
        $this->loginAttempts->purgeExpired();

        $attempt = $this->loginAttempts->findByIp($ip);
        $used = $attempt === null ? 0 : (int) $attempt->attempts;

        if ($used >= self::MAX_ATTEMPTS) {
            return LoginResult::blocked();
        }

        $user = $this->users->findCredentialsByEmail($email);
        $valid = $user !== null
            && (int) $user->is_active === 1
            && password_verify($password, (string) $user->password_hash);

        if (!$valid) {
            $total = $this->loginAttempts->recordFailure($ip);
            $remaining = self::MAX_ATTEMPTS - $total;

            if ($remaining <= 0) {
                return LoginResult::blocked();
            }

            return LoginResult::invalid($remaining);
        }

        // Connexion réussie : on remet le compteur de l'IP à zéro.
        $this->loginAttempts->clear($ip);
        $this->users->updateLastLoginAt((int) $user->id);

        $this->session->regenerate(true);
        $this->session->set('user_id', (int) $user->id);

        return LoginResult::success((int) $user->id);
    }

    /**
     * Raccourci historique : retourne l'id utilisateur ou null.
     * Préférez attempt() pour connaître le blocage et les essais restants.
     */
    public function login(string $email, string $password, string $ip = '0.0.0.0'): ?int
    {
        $result = $this->attempt($email, $password, $ip);

        return $result->isSuccess() ? $result->userId() : null;
    }

    public function logout(): void
    {
        $this->session->delete('user_id');
        $this->session->regenerate(true);
    }

    public function check(): bool
    {
        return $this->id() !== null;
    }

    public function id(): ?int
    {
        $userId = $this->session->get('user_id');

        return $userId === null ? null : (int) $userId;
    }
}
