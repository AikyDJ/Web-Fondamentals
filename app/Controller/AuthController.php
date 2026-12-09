<?php

declare(strict_types=1);

namespace App\Controller;

use App\service\Auth\Auth;
use App\service\Security\Csrf;
use flight\Engine;

/**
 * Endpoints d'authentification.
 *
 * - POST /connexion : formulaire HTML (CSRF) → redirection ou page d'erreur
 * - POST /login     : API JSON (pas de CSRF, clients non-navigateur)
 * - POST /deconnexion : formulaire HTML de déconnexion
 * - POST /logout    : API JSON de déconnexion
 *
 * La logique vit dans App\service\Auth\Auth ; ce contrôleur lit la requête,
 * choisit le format de réponse et ne manipule jamais la session directement.
 */
class AuthController
{
    /** @var Engine */
    private $app;

    /** @var Auth */
    private $auth;

    /** @var Csrf */
    private $csrf;

    public function __construct(Engine $app, Auth $auth, Csrf $csrf)
    {
        $this->app = $app;
        $this->auth = $auth;
        $this->csrf = $csrf;
    }

    /**
     * POST /connexion — soumission du formulaire de la page existante.
     */
    public function loginForm(): void
    {
        $data = $this->app->request()->data;
        $email = trim((string) ($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $token = $data['_csrf'] ?? null;

        if (!$this->csrf->validate(is_string($token) ? $token : null)) {
            $this->app->response()->status(400);
            $this->renderLogin('Votre session a expiré. Rechargez la page et réessayez.', $email);
            return;
        }

        $result = $this->auth->attempt($email, $password, $this->clientIp());

        if ($result->isSuccess()) {
            $this->app->redirect('/tableau-de-bord', 303);
            return;
        }

        if ($result->isBlocked()) {
            $response = $this->app->response();
            $response->status(429);
            $response->header('Retry-After', '86400');
            $this->app->render('jirama/erreur', [
                'titre' => 'Accès temporairement bloqué',
                'message' => 'Trop de tentatives de connexion échouées depuis votre '
                    . 'adresse IP. Réessayez dans 24 heures.',
            ]);
            return;
        }

        $this->app->response()->status(401);
        $this->renderLogin(
            'Identifiants incorrects. Il vous reste '
                . $result->remainingAttempts()
                . ' tentative(s) avant un blocage temporaire.',
            $email
        );
    }

    /**
     * POST /login — API JSON.
     */
    public function login(): void
    {
        $data = $this->app->request()->data;
        $email = trim((string) ($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        $result = $this->auth->attempt($email, $password, $this->clientIp());

        if ($result->isSuccess()) {
            $this->app->json([
                'message' => 'Connexion réussie',
                'user_id' => $result->userId(),
            ]);
            return;
        }

        if ($result->isBlocked()) {
            $this->app->json([
                'error' => 'Trop de tentatives. Réessayez dans 24 heures.',
                'retry_after' => 86400,
            ], 429);
            return;
        }

        $this->app->json([
            'error' => 'Identifiants invalides',
            'remaining_attempts' => $result->remainingAttempts(),
        ], 401);
    }

    /**
     * POST /deconnexion — formulaire HTML (CSRF) puis retour à la connexion.
     */
    public function logoutForm(): void
    {
        $data = $this->app->request()->data;
        $token = $data['_csrf'] ?? null;

        if (!$this->csrf->validate(is_string($token) ? $token : null)) {
            $this->app->response()->status(400);
            $this->app->render('jirama/erreur', [
                'titre' => 'Demande invalide',
                'message' => 'Votre session a expiré. Rechargez la page avant de vous déconnecter.',
            ]);
            return;
        }

        $this->auth->logout();
        $this->app->redirect('/connexion', 303);
    }

    /**
     * POST /logout — API JSON.
     */
    public function logout(): void
    {
        $this->auth->logout();

        $this->app->json(['message' => 'Déconnexion réussie']);
    }

    private function renderLogin(string $error, string $email): void
    {
        $this->app->render('jirama/connexion', [
            'csrf_token' => $this->csrf->token(),
            'email' => $email,
            'error' => $error,
        ]);
    }

    /**
     * IP réelle du client. On utilise REMOTE_ADDR (Request::$ip) et non les
     * en-têtes X-Forwarded-* qui sont falsifiables sans proxy de confiance.
     */
    private function clientIp(): string
    {
        $ip = trim((string) $this->app->request()->ip);

        return filter_var($ip, FILTER_VALIDATE_IP) === false ? 'unknown' : $ip;
    }
}
