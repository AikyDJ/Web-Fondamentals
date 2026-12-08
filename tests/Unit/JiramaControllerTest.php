<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\JiramaController;
use flight\Engine;
use PHPUnit\Framework\TestCase;

class JiramaControllerTest extends TestCase
{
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

    public function testAppPagesPassSidebarVariables(): void
    {
        $cases = [
            'tableauDeBord' => ['jirama/tableau_de_bord', ['sidebar_active' => 'tableau_de_bord', 'sidebar_user' => null]],
            'compteurs' => ['jirama/compteurs', ['sidebar_active' => 'compteurs', 'sidebar_user' => null]],
            'facturation' => ['jirama/facturation', ['sidebar_active' => 'facturation', 'sidebar_user' => ['initial' => 'FR', 'name' => 'Fanja R.', 'role' => 'Caissière']]],
            'mobile' => ['jirama/mobile', ['sidebar_active' => 'mobile', 'sidebar_user' => ['initial' => 'FR', 'name' => 'Fanja R.', 'role' => 'Caissière']]],
            'utilisateurs' => ['jirama/utilisateurs', ['sidebar_active' => 'utilisateurs', 'sidebar_user' => null]],
        ];

        foreach ($cases as $method => [$template, $data]) {
            $app = $this->mockApp($template, $data);
            $controller = new JiramaController($app);
            $controller->$method();
        }
    }

    public function testPublicPagesRenderWithoutSidebarData(): void
    {
        $app = $this->mockApp('jirama/accueil', null);
        (new JiramaController($app))->accueil();

        $app = $this->mockApp('jirama/connexion', null);
        (new JiramaController($app))->connexion();
    }
}
