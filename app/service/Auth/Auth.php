<?php

declare(strict_types=1);

namespace App\service\Auth;

use App\repository\UserRepository;
use flight\Session;


final class Auth
{
    /** @var UserRepository */
    private $users;

    /** @var Session */
    private $session;

    public function __construct(UserRepository $users, Session $session)
    {
        $this->users = $users;
        $this->session = $session;
    }

    /**
     * Vérifie les identifiants et ouvre la session.
     *
     * Retourne l'id utilisateur en cas de succès, null sinon.
     */
    public function login(string $email, string $password): ?int
    {
        $user = $this->users->findCredentialsByEmail($email);

        if ($user === null) {
            return null;
        }

        if ((int) $user->is_active !== 1) {
            return null;
        }

        if (!password_verify($password, (string) $user->password_hash)) {
            return null;
        }

        $this->session->regenerate(true);
        $this->session->set('user_id', (int) $user->id);

        return (int) $user->id;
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
