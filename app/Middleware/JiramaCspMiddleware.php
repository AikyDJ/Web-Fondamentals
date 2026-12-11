<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use Tracy\Debugger;

/**
 * CSP dédiée aux pages Rano & Jiro Pro.
 *
 * Les assets (Tailwind compilé, polices, images) sont servis localement, donc
 * aucune origine externe n'est nécessaire. Ce middleware conserve une politique
 * explicite et autonome pour ces pages, avec le nonce de requête pour les
 * éventuels styles inline de Tracy en développement.
 *
 * S'exécute APRÈS SecurityHeadersMiddleware et remplace uniquement l'en-tête
 * Content-Security-Policy.
 */
class JiramaCspMiddleware
{
    /** @var Engine */
    private $app;

    /**
     * @param Engine $app
     */
    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    /**
     * @param array<string,mixed> $params
     */
    public function before(array $params): void
    {
        $nonce = (string) $this->app->get('csp_nonce');

        // Tracy debug bar injects inline CSS in development.
        $styleSrc = "'self' 'nonce-{$nonce}'";
        if (class_exists(Debugger::class) && Debugger::$showBar === true) {
            $styleSrc = "'self' 'unsafe-inline'";
        }

        $csp = "default-src 'self'; "
            . "script-src 'self' 'nonce-{$nonce}'; "
            . "style-src {$styleSrc}; "
            . "font-src 'self'; "
            . "img-src 'self' data:;";

        $this->app->response()->header('Content-Security-Policy', $csp);
    }
}
