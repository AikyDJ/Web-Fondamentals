<?php

declare(strict_types=1);

namespace App\Controller;

use App\Services\ClientService;
use flight\Engine;
use Throwable;

/**
 * Jirama clients/users listing.
 *
 * Uses ClientService for the dynamic user list and renders the
 * jirama/utilisateurs template.
 */
class ClientController
{
    /** @var Engine */
    private $app;

    /** @var ClientService */
    private $clientService;

    public function __construct(Engine $app, ClientService $clientService)
    {
        $this->app = $app;
        $this->clientService = $clientService;
    }

    public function index(): void
    {
        $clients = [];
        $error = null;

        try {
            $clients = $this->clientService->listClients();
        } catch (Throwable $e) {
            // Keep the page renderable even when the DB/table is not ready.
            $error = $e->getMessage();
        }

        $this->app->render('jirama/utilisateurs', [
            'sidebar_active' => 'utilisateurs',
            'sidebar_user' => null,
            'clients' => $clients,
            'clients_error' => $error,
        ]);
    }
}
