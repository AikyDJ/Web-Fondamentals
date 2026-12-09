<?php

declare(strict_types=1);

namespace App\Controller;

use App\service\Auth\Auth;
use flight\Engine;

/**
 * Endpoints d'authentification (JSON).
 *
 * La logique vit dans App\service\Auth\Auth ; ce contrôleur ne fait que
 * lire la requête et renvoyer la réponse, comme le snippet de départ.
 */
class AuthController
{
    /** @var Engine */
    private $app;

    /** @var Auth */
    private $auth;

    public function __construct(Engine $app, Auth $auth)
    {
        $this->app = $app;
        $this->auth = $auth;
    }

    public function login(): void
    {
        $data = $this->app->request()->data;
        $email = trim((string) ($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        $userId = $this->auth->login($email, $password);

        if ($userId === null) {
            $this->app->json(['error' => 'Identifiants invalides'], 401);
            return;
        }

        $this->app->json(['message' => 'Connexion réussie', 'user_id' => $userId]);
    }

    public function logout(): void
    {
        $this->auth->logout();

        $this->app->json(['message' => 'Déconnexion réussie']);
    }
}
