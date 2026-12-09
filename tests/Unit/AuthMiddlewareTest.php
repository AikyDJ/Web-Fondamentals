<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\AuthMiddleware;
use App\repository\LoginAttemptRepository;
use App\repository\UserRepository;
use App\service\Auth\Auth;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\Engine;
use flight\net\Request;
use flight\net\Response;
use flight\Session;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class AuthMiddlewareTest extends TestCase
{
    /** @var Session */
    private $session;

    /** @var Auth */
    private $auth;

    protected function setUp(): void
    {
        $db = DatabaseFactory::create(new Config([
            'database' => [
                'driver' => 'sqlite',
                'file_path' => ':memory:',
            ],
        ]));

        $this->session = new Session([
            'test_mode' => true,
            'start_session' => false,
        ]);
        $this->auth = new Auth(
            new UserRepository($db),
            new LoginAttemptRepository($db),
            $this->session
        );
    }

    /**
     * @return Engine&MockObject
     */
    private function makeEngine(Request $request, ?Response $response = null): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'response', 'halt', 'jsonHalt'])
            ->onlyMethods(['get'])
            ->getMock();

        $app->method('get')->willReturn('/');
        $app->method('request')->willReturn($request);
        $app->method('response')->willReturn($response ?? new Response());

        return $app;
    }

    public function testAllowsAuthenticatedUser(): void
    {
        $this->session->set('user_id', 7);

        $request = new Request();
        $app = $this->makeEngine($request);
        $app->expects($this->never())->method('halt');

        $middleware = new AuthMiddleware($app, $this->auth);
        $middleware->before([]);
    }

    public function testRedirectsUnauthenticatedPageRequest(): void
    {
        $request = new Request();
        $request->ajax = false;
        $request->accept = 'text/html';
        $response = new Response();

        $app = $this->makeEngine($request, $response);
        $app->expects($this->once())->method('halt')->with(302);

        $middleware = new AuthMiddleware($app, $this->auth);
        $middleware->before([]);

        $this->assertSame('/connexion', $response->getHeader('Location'));
    }

    public function testReturnsJsonForUnauthenticatedApiRequest(): void
    {
        $request = new Request();
        $request->ajax = true;
        $request->accept = 'application/json';

        $app = $this->makeEngine($request);
        $app->expects($this->once())
            ->method('jsonHalt')
            ->with(['error' => 'Authentification requise'], 401);

        $middleware = new AuthMiddleware($app, $this->auth);
        $middleware->before([]);
    }
}
