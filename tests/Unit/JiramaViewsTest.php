<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

/**
 * Locks the Rano & Jiro templates: every jirama page must render through Twig
 * with the shared layout + sidebar partial (catches broken includes/syntax).
 */
class JiramaViewsTest extends TestCase
{
    /**
     * @return array<string, array<string, mixed>>
     */
    private static function pages(): array
    {
        return [
            'accueil' => [],
            'connexion' => [],
            'erreur' => [
                'titre' => 'Erreur',
                'message' => 'Message de test.',
            ],
            'tableau_de_bord' => ['sidebar_active' => 'tableau_de_bord', 'sidebar_user' => null],
            'compteurs' => ['sidebar_active' => 'compteurs', 'sidebar_user' => null],
            'facturation' => ['sidebar_active' => 'facturation', 'sidebar_user' => null],
            'mobile' => ['sidebar_active' => 'mobile', 'sidebar_user' => null],
            'utilisateurs' => ['sidebar_active' => 'utilisateurs', 'sidebar_user' => null],
        ];
    }

    public function testEveryJiramaPageRendersThroughLayout(): void
    {
        $viewsPath = dirname(__DIR__, 2) . '/app/views';
        $twig = new Environment(new FilesystemLoader($viewsPath), [
            'cache' => false,
            'strict_variables' => true,
        ]);
        $twig->addGlobal('base_url', '/');
        $twig->addGlobal('csp_nonce', 'test-nonce');

        foreach (self::pages() as $name => $data) {
            $html = $twig->render('jirama/' . $name . '.twig', $data);

            $this->assertStringContainsString('<!DOCTYPE html>', $html, $name);
            $this->assertStringContainsString('<title>', $html, $name);
            $this->assertStringContainsString('assets/css/jirama.css', $html, $name);
            $this->assertStringNotContainsString('cdn.tailwindcss.com', $html, $name);
            $this->assertStringNotContainsString('fonts.googleapis.com', $html, $name);
        }
    }

    public function testAppPagesIncludeSharedSidebar(): void
    {
        $viewsPath = dirname(__DIR__, 2) . '/app/views';
        $twig = new Environment(new FilesystemLoader($viewsPath), [
            'cache' => false,
            'strict_variables' => true,
        ]);
        $twig->addGlobal('base_url', '/');
        $twig->addGlobal('csp_nonce', 'test-nonce');

        foreach (['tableau_de_bord', 'compteurs', 'facturation', 'mobile', 'utilisateurs'] as $name) {
            $html = $twig->render('jirama/' . $name . '.twig', [
                'sidebar_active' => $name,
                'sidebar_user' => ['initial' => 'MA', 'name' => 'Miora A.', 'role' => 'Administratrice'],
            ]);

            $this->assertStringContainsString('Navigation principale', $html, $name);
            $this->assertStringContainsString('href="/tableau-de-bord"', $html, $name);
            $this->assertStringContainsString('action="/deconnexion"', $html, $name);
        }
    }

    public function testSidebarHidesProfileWhenNoUser(): void
    {
        $viewsPath = dirname(__DIR__, 2) . '/app/views';
        $twig = new Environment(new FilesystemLoader($viewsPath), [
            'cache' => false,
            'strict_variables' => true,
        ]);
        $twig->addGlobal('base_url', '/');
        $twig->addGlobal('csp_nonce', 'test-nonce');

        $html = $twig->render('jirama/tableau_de_bord.twig', ['sidebar_active' => 'tableau_de_bord', 'sidebar_user' => null]);

        $this->assertStringContainsString('Navigation principale', $html);
        $this->assertStringNotContainsString('action="/deconnexion"', $html);
    }

    public function testSidebarMarksActiveItem(): void
    {
        $viewsPath = dirname(__DIR__, 2) . '/app/views';
        $twig = new Environment(new FilesystemLoader($viewsPath), [
            'cache' => false,
            'strict_variables' => true,
        ]);
        $twig->addGlobal('base_url', '/');
        $twig->addGlobal('csp_nonce', 'test-nonce');

        $html = $twig->render('jirama/compteurs.twig', ['sidebar_active' => 'compteurs', 'sidebar_user' => null]);
        $this->assertStringContainsString('bg-light-primary text-light-on-primary font-label text-label-lg', $html);
    }
}
