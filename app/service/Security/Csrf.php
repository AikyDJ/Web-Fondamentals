<?php

declare(strict_types=1);

namespace App\service\Security;

use flight\Session;

/**
 * Jeton CSRF stocké en session pour les formulaires HTML.
 *
 * Le login est un POST qui change l'état (ouverture de session) : le jeton
 * est vérifié par AuthController::loginForm(). Les endpoints JSON publics
 * (ex. POST /login) peuvent être appelés par des clients non-navigateur ; ils
 * ne dépendent pas de ce jeton.
 */
final class Csrf
{
    private const SESSION_KEY = 'csrf_token';

    /** @var Session */
    private $session;

    public function __construct(Session $session)
    {
        $this->session = $session;
    }

    /**
     * Retourne le jeton de la session, en le créant au besoin.
     */
    public function token(): string
    {
        $token = $this->session->get(self::SESSION_KEY);

        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set(self::SESSION_KEY, $token);
        }

        return $token;
    }

    /**
     * Vérifie un jeton soumis en temps constant.
     */
    public function validate(?string $token): bool
    {
        if (!is_string($token) || $token === '') {
            return false;
        }

        $expected = $this->session->get(self::SESSION_KEY);

        if (!is_string($expected) || $expected === '') {
            return false;
        }

        return hash_equals($expected, $token);
    }
}
