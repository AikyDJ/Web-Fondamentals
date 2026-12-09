<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AuthController;
use App\repository\LoginAttemptRepository;
use App\repository\UserRepository;
use App\service\Auth\Auth;
use App\service\Security\Csrf;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\net\Response;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class AuthControllerTest extends TestCase
{
    /** @var SimplePdo */
    private $db;

    /** @var Session */
    private $session;

    /** @var Auth */
    private $auth;

    /** @var Csrf */
    private $csrf;

    /** @var int */
    private $userId;

    protected function setUp(): void
    {
        $this->db = DatabaseFactory::create(new Config([
            'database' => [
                'driver' => 'sqlite',
                'file_path' => ':memory:',
            ],
        ]));

        $schemaPath = dirname(__DIR__, 2) . '/script/Jirama-7-12-2026.sql';
        $schema = file_get_contents($schemaPath);
        $this->assertNotFalse($schema, 'Unable to read the Jirama schema.');
        $this->db->exec((string) $schema);

        $this->db->prepare(
            'INSERT INTO users (email, password_hash, is_active) VALUES (?, ?, 1)'
        )->execute(['user@example.test', password_hash('secret', PASSWORD_DEFAULT)]);
        $this->userId = (int) $this->db->lastInsertId();

        $this->session = new Session([
            'test_mode' => true,
            'start_session' => false,
        ]);
        $this->auth = new Auth(
            new UserRepository($this->db),
            new LoginAttemptRepository($this->db),
            $this->session
        );
        $this->csrf = new Csrf($this->session);
    }

    /**
     * @return Engine&MockObject
     */
    private function makeEngine(Request $request, Response $response): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'response', 'json', 'render', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($request);
        $app->method('response')->willReturn($response);

        return $app;
    }

    /**
     * @param array<string,mixed> $data
     */
    private function makeRequest(array $data, string $ip = '198.51.100.50'): Request
    {
        $request = new Request();
        $request->data = new Collection($data);
        $request->ip = $ip;

        return $request;
    }

    public function testJsonLoginReturnsUserIdForValidCredentials(): void
    {
        $request = $this->makeRequest([
            'email' => 'user@example.test',
            'password' => 'secret',
        ]);
        $app = $this->makeEngine($request, new Response());
        $app->expects($this->once())
            ->method('json')
            ->with([
                'message' => 'Connexion réussie',
                'user_id' => $this->userId,
            ]);

        $controller = new AuthController($app, $this->auth, $this->csrf);
        $controller->login();
    }

    public function testJsonLoginReturns401WithRemainingAttempts(): void
    {
        $request = $this->makeRequest([
            'email' => 'user@example.test',
            'password' => 'wrong',
        ]);
        $app = $this->makeEngine($request, new Response());
        $app->expects($this->once())
            ->method('json')
            ->with([
                'error' => 'Identifiants invalides',
                'remaining_attempts' => 4,
            ], 401);

        $controller = new AuthController($app, $this->auth, $this->csrf);
        $controller->login();
    }

    public function testFormLoginRedirectsToDashboardOnSuccess(): void
    {
        $token = $this->csrf->token();
        $request = $this->makeRequest([
            'email' => 'user@example.test',
            'password' => 'secret',
            '_csrf' => $token,
        ]);
        $app = $this->makeEngine($request, new Response());
        $app->expects($this->once())
            ->method('redirect')
            ->with('/tableau-de-bord', 303);

        $controller = new AuthController($app, $this->auth, $this->csrf);
        $controller->loginForm();
    }

    public function testFormLoginRejectsInvalidCsrfToken(): void
    {
        $request = $this->makeRequest([
            'email' => 'user@example.test',
            'password' => 'secret',
            '_csrf' => 'forged',
        ]);
        $response = new Response();
        $app = $this->makeEngine($request, $response);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'jirama/connexion',
                $this->callback(function (array $data): bool {
                    return $data['email'] === 'user@example.test'
                        && strpos((string) $data['error'], 'session a expiré') !== false;
                })
            );

        $controller = new AuthController($app, $this->auth, $this->csrf);
        $controller->loginForm();

        $this->assertSame(400, $response->status());
    }

    public function testFormLoginShowsErrorPageWhenIpIsBlocked(): void
    {
        $this->db->prepare(
            'INSERT INTO login_attempt (ip_address, attempts, last_attempt_at)
             VALUES (?, ?, datetime(\'now\'))'
        )->execute(['198.51.100.51', Auth::MAX_ATTEMPTS]);

        $token = $this->csrf->token();
        $request = $this->makeRequest([
            'email' => 'user@example.test',
            'password' => 'secret',
            '_csrf' => $token,
        ], '198.51.100.51');
        $response = new Response();
        $app = $this->makeEngine($request, $response);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'jirama/erreur',
                $this->callback(function (array $data): bool {
                    return $data['titre'] === 'Accès temporairement bloqué';
                })
            );

        $controller = new AuthController($app, $this->auth, $this->csrf);
        $controller->loginForm();

        $this->assertSame(429, $response->status());
        $this->assertSame('86400', $response->getHeader('Retry-After'));
    }

    public function testLogoutFormClearsSessionAndRedirects(): void
    {
        $token = $this->csrf->token();
        $this->session->set('user_id', $this->userId);

        $request = $this->makeRequest(['_csrf' => $token]);
        $app = $this->makeEngine($request, new Response());
        $app->expects($this->once())
            ->method('redirect')
            ->with('/connexion', 303);

        $controller = new AuthController($app, $this->auth, $this->csrf);
        $controller->logoutForm();

        $this->assertNull($this->session->get('user_id'));
    }
}
