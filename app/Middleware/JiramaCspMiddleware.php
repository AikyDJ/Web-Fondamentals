<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;

/**
 * CSP dédiée aux pages Rano & Jiro (Tailwind Play CDN + Google Fonts).
 *
 * S'exécute APRÈS SecurityHeadersMiddleware dans le groupe de routes jirama
 * et remplace uniquement l'en-tête Content-Security-Policy :
 *   - script-src : CDN Tailwind Play (compilation JIT dans le navigateur) ;
 *   - style-src 'unsafe-inline' : le CDN injecte ses <style> à l'exécution ;
 *   - font-src : polices Google Fonts ;
 *   - img-src https: : visuels éditoriaux hébergés (googleusercontent).
 *
 * Ce relâchement est délibéré et limité à ce groupe de routes ; le reste de
 * l'application garde la CSP stricte avec nonce (voir SECURITY.md).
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
        $csp = "default-src 'self'; "
            . "script-src 'self' https://cdn.tailwindcss.com; "
            . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
            . "font-src 'self' https://fonts.gstatic.com; "
            . "img-src 'self' data: https:;";

        $this->app->response()->header('Content-Security-Policy', $csp);
    }
}
