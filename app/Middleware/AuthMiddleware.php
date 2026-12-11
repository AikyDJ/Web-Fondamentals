<?php

declare(strict_types=1);

namespace App\Middleware;

use App\service\Auth\Auth;
use flight\Engine;

/**
 * Protège les routes qui nécessitent une session authentifiée.
 *
 * - page HTML : redirection vers /connexion
 * - requête JSON/AJAX : 401 JSON
 */
class AuthMiddleware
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

    /**
     * @param array<string,mixed> $params
     */
    public function before(array $params): void
    {
        if ($this->auth->check()) {
            return;
        }

        $request = $this->app->request();

        if ($request->ajax === true || stripos($request->accept, 'application/json') !== false) {
            $this->app->jsonHalt(['error' => 'Authentification requise'], 401);
            return;
        }

        $base = rtrim((string) $this->app->get('flight.base_url'), '/') . '/';
        $this->app->response()->header('Location', $base . 'connexion');
        $this->app->halt(302);
    }
}
