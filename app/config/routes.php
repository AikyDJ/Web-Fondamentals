<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 * @var \App\Utils\Config $config
 */

use App\Controller\ClientController;
use App\Controller\HomeController;
use App\Controller\JiramaController;
use App\Controller\PostController;
use App\Middleware\JiramaCspMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;

$router->group('', function (Router $router) use ($config) {
$router->group('', function (Router $router) {
    $router->get('/', [JiramaController::class, 'accueil']);

    //Mande ilay Routes rehetra mila alamina fotsiny ny fomba fanaovana any ilay group function fa tsy tadididko 
    //Mande ilay Routes rehetra mila alamina fotsiny ny fomba fanaovana any ilay group function fa tsy tadididko
    //Loatra ny fanaovana any ilay izy
    $router->group('/', function (Router $router) {
        $router->get('/accueil', [JiramaController::class, 'accueil']);
        $router->get('/connexion', [JiramaController::class, 'connexion']);
        $router->get('/tableau-de-bord', [JiramaController::class, 'tableauDeBord']);
        $router->get('/compteurs', [JiramaController::class, 'compteurs']);
        $router->get('/facturation', [JiramaController::class, 'facturation']);
        $router->get('/mobile', [JiramaController::class, 'mobile']);
        // utilisateurs routes
        $router->group('/utilisateurs', function (Router $router) {
            $router->get('', [ClientController::class, 'index']);
            $router->get('/@id:[0-9]+', [ClientController::class, 'detail']);
        });
    }, [JiramaCspMiddleware::class]);

    ///Ito mo ilay any FlightPHP donc tsy izao no nanao anle izy
    // Any sckeleton io
}, [SecurityHeadersMiddleware::class]);
