<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 * @var \App\Utils\Config $config
 */

use App\Controller\HomeController;
use App\Controller\JiramaController;
use App\Controller\PostController;
use App\Middleware\JiramaCspMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;

$router->group('', function (Router $router) use ($config) {
    $router->get('/', [HomeController::class, 'index']);

    // Pages Rano & Jiro Pro (maquettes). JiramaCspMiddleware runs after
    // SecurityHeadersMiddleware and relaxes CSP for these routes only.
    $router->group('', function (Router $router) {
        $router->get('/accueil', [JiramaController::class, 'accueil']);
        $router->get('/connexion', [JiramaController::class, 'connexion']);
        $router->get('/tableau-de-bord', [JiramaController::class, 'tableauDeBord']);
        $router->get('/compteurs', [JiramaController::class, 'compteurs']);
        $router->get('/facturation', [JiramaController::class, 'facturation']);
        $router->get('/mobile', [JiramaController::class, 'mobile']);
        $router->get('/utilisateurs', [JiramaController::class, 'utilisateurs']);
    }, [JiramaCspMiddleware::class]);

    // Posts demo requires SimplePdo (PostController). Skip when DB is disabled.
    if (DatabaseFactory::isEnabled($config)) {
        $router->get('/posts', [PostController::class, 'index']);
        $router->get('/posts/@id:[0-9]+', [PostController::class, 'show']);

        $router->group('/api', function (Router $router) {
            $router->get('/posts', [PostController::class, 'apiIndex']);
            $router->get('/posts/@id:[0-9]+', [PostController::class, 'apiShow']);
        });
    }
}, [SecurityHeadersMiddleware::class]);
