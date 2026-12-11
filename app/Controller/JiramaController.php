<?php

declare(strict_types=1);

namespace App\Controller;

use App\service\Security\Csrf;
use flight\Engine;

/**
 * Rano & Jiro Pro pages (maquettes portées en Twig).
 *
 * Chaque action rend un template sous app/views/jirama/ et passe les
 * variables de la barre latérale partagée (_sidebar.twig) :
 *   - sidebar_active : identifiant de l'entrée de navigation active
 *   - sidebar_user   : profil affiché en bas de la barre latérale (null tant
 *                      que l'authentification n'est pas branchée)
 *
 * Les listes sont volontairement vides : les templates contiennent un seul
 * modèle de ligne/carte, prêt à être alimenté par la base de données.
 *
 * No Flight:: facade. No $_ENV.
 */
class JiramaController
{
    /** @var Engine */
    private $app;

    /** @var Csrf */
    private $csrf;

    /**
     * @param Engine $app
     * @param Csrf   $csrf
     */
    public function __construct(Engine $app, Csrf $csrf)
    {
        $this->app = $app;
        $this->csrf = $csrf;
    }

    public function accueil(): void
    {
        $this->app->render('jirama/accueil');
    }

    public function connexion(): void
    {
        $this->app->render('jirama/connexion', [
            'csrf_token' => $this->csrf->token(),
        ]);
    }

    public function tableauDeBord(): void
    {
        $this->renderApp('jirama/tableau_de_bord', 'tableau_de_bord', [
            'notifications_count' => 0,
            'metrics' => [],
            'mouvements' => [],
            'notifications' => [],
        ]);
    }

    public function compteurs(): void
    {
        $this->renderApp('jirama/compteurs', 'compteurs', [
            'notifications_count' => 0,
            'compteurs' => [],
            'total_compteurs' => 0,
            'consommation' => 0,
            'tarif' => 0,
            'montant' => 0,
        ]);
    }

    public function facturation(): void
    {
        $this->renderApp('jirama/facturation', 'facturation', [
            'notifications_count' => 0,
            'factures' => [],
            'facture_active' => null,
            'modes_paiement' => [],
        ]);
    }

    public function mobile(): void
    {
        $this->renderApp('jirama/mobile', 'mobile', [
            'notifications_count' => 0,
            'comptes_mobile' => [],
            'historique' => [],
        ]);
    }



    /**
     * @param array<string, mixed> $data
     */
    private function renderApp(string $template, string $active, array $data = []): void
    {
        $this->app->render($template, array_merge([
            'sidebar_active' => $active,
            'sidebar_user' => null,
            'csrf_token' => $this->csrf->token(),
        ], $data));
    }
}
