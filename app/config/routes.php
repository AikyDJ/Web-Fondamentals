<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 * @var \App\Utils\Config $config
 */

use App\Controller\AuthController;
use App\Controller\HomeController;
use App\Controller\JiramaController;
use App\Controller\PostController;
use App\Middleware\AuthMiddleware;
use App\Middleware\JiramaCspMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;

$router->group('', function (Router $router) use ($config) {
    $router->get('/', [JiramaController::class, 'accueil']);

    //Mande ilay Routes rehetra mila alamina fotsiny ny fomba fanaovana any ilay group function fa tsy tadididko 
    //Loatra ny fanaovana any ilay izy
    $router->group('/', function (Router $router) {
        // Pages publiques
        $router->get('/accueil', [JiramaController::class, 'accueil']);
        $router->get('/connexion', [JiramaController::class, 'connexion']);

        // Pages de l'application protégées par l'authentification
        $router->group('', function (Router $router) {
            $router->get('/tableau-de-bord', [JiramaController::class, 'tableauDeBord']);
            $router->get('/compteurs', [JiramaController::class, 'compteurs']);
            $router->get('/facturation', [JiramaController::class, 'facturation']);
            $router->get('/mobile', [JiramaController::class, 'mobile']);
            $router->get('/utilisateurs', [JiramaController::class, 'utilisateurs']);
        }, [AuthMiddleware::class]);
    }, [JiramaCspMiddleware::class]);

    ///Ito mo ilay any FlightPHP donc tsy izao no nanao anle izy
    if (DatabaseFactory::isEnabled($config)) {
        $router->post('/login', [AuthController::class, 'login']);
        $router->post('/logout', [AuthController::class, 'logout']);

        $router->get('/posts', [PostController::class, 'index']);
        $router->get('/posts/@id:[0-9]+', [PostController::class, 'show']);

        $router->group('/api', function (Router $router) {
            $router->get('/posts', [PostController::class, 'apiIndex']);
            $router->get('/posts/@id:[0-9]+', [PostController::class, 'apiShow']);
        });
    }
}, [SecurityHeadersMiddleware::class]);
