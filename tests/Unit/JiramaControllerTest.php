<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\JiramaController;
use App\service\Security\Csrf;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class JiramaControllerTest extends TestCase
{
    private function makeCsrf(): Csrf
    {
        $session = new Session([
            'test_mode' => true,
            'start_session' => false,
        ]);
        $session->set('csrf_token', 'test-token');

        return new Csrf($session);
    }

    /**
     * @param array<string, mixed>|null $expectedData
     *
     * @return Engine
     */
    private function mockApp(string $expectedTemplate, ?array $expectedData): Engine
    {
        // render() is a mapped Engine method (via __call), not a real method
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();

        if ($expectedData === null) {
            $app->expects($this->once())
                ->method('render')
                ->with($expectedTemplate);
        } else {
            $app->expects($this->once())
                ->method('render')
                ->with($expectedTemplate, $this->identicalTo($expectedData));
        }

        return $app;
    }

    public function testAppPagesPassSidebarVariablesAndEmptyLists(): void
    {
        $cases = [
            'tableauDeBord' => ['jirama/tableau_de_bord', [
                'sidebar_active' => 'tableau_de_bord',
                'sidebar_user' => null,
                'csrf_token' => 'test-token',
                'notifications_count' => 0,
                'metrics' => [],
                'mouvements' => [],
                'notifications' => [],
            ]],
            'compteurs' => ['jirama/compteurs', [
                'sidebar_active' => 'compteurs',
                'sidebar_user' => null,
                'csrf_token' => 'test-token',
                'notifications_count' => 0,
                'compteurs' => [],
                'total_compteurs' => 0,
                'consommation' => 0,
                'tarif' => 0,
                'montant' => 0,
            ]],
            'facturation' => ['jirama/facturation', [
                'sidebar_active' => 'facturation',
                'sidebar_user' => null,
                'csrf_token' => 'test-token',
                'notifications_count' => 0,
                'factures' => [],
                'facture_active' => null,
                'modes_paiement' => [],
            ]],
            'mobile' => ['jirama/mobile', [
                'sidebar_active' => 'mobile',
                'sidebar_user' => null,
                'csrf_token' => 'test-token',
                'notifications_count' => 0,
                'comptes_mobile' => [],
                'historique' => [],
            ]],
        ];

        foreach ($cases as $method => [$template, $data]) {
            $app = $this->mockApp($template, $data);
            $controller = new JiramaController($app, $this->makeCsrf());
            $controller->$method();
        }
    }

    public function testAccueilRendersWithoutSidebarData(): void
    {
        $app = $this->mockApp('jirama/accueil', null);
        (new JiramaController($app, $this->makeCsrf()))->accueil();
    }

    public function testConnexionPassesCsrfToken(): void
    {
        $app = $this->mockApp('jirama/connexion', ['csrf_token' => 'test-token']);
        (new JiramaController($app, $this->makeCsrf()))->connexion();
    }
}
