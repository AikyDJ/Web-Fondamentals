<?php

declare(strict_types=1);

namespace App\Controller;

use flight\Engine;

/**
 * Rano & Jiro Pro pages (maquettes portées en Twig).
 *
 * Chaque action rend un template sous app/views/jirama/ et passe les
 * variables de la barre latérale partagée (_sidebar.html) :
 *   - sidebar_active : identifiant de l'entrée de navigation active
 *   - sidebar_user   : profil affiché en bas de la barre latérale
 *
 * No Flight:: facade. No $_ENV.
 */
class JiramaController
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

    public function accueil(): void
    {
        $this->app->render('jirama/accueil');
    }

    public function connexion(): void
    {
        $this->app->render('jirama/connexion');
    }

    public function tableauDeBord(): void
    {
        $this->renderApp('jirama/tableau_de_bord', 'tableau_de_bord');
    }

    public function compteurs(): void
    {
        $this->renderApp('jirama/compteurs', 'compteurs');
    }

    public function facturation(): void
    {
        $this->renderApp('jirama/facturation', 'facturation', [
            'initial' => 'FR',
            'name' => 'Fanja R.',
            'role' => 'Caissière',
        ]);
    }

    public function mobile(): void
    {
        $this->renderApp('jirama/mobile', 'mobile', [
            'initial' => 'FR',
            'name' => 'Fanja R.',
            'role' => 'Caissière',
        ]);
    }

    public function utilisateurs(): void
    {
        $this->renderApp('jirama/utilisateurs', 'utilisateurs');
    }

    /**
     * @param array{initial: string, name: string, role: string}|null $user
     */
    private function renderApp(string $template, string $active, ?array $user = null): void
    {
        $this->app->render($template, [
            'sidebar_active' => $active,
            'sidebar_user' => $user,
        ]);
    }
}
