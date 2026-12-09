<?php

declare(strict_types=1);

namespace App\Controller;

use App\Services\ClientService;
use App\service\Security\Csrf;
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

    /** @var Csrf */
    private $csrf;

    public function __construct(Engine $app, ClientService $clientService, Csrf $csrf)
    {
        $this->app = $app;
        $this->clientService = $clientService;
        $this->csrf = $csrf;
    }

    public function index(): void
    {
        $this->renderIndex();
    }

    public function store(): void
    {
        $request = $this->app->request();
        $data = [
            'nom_complet' => $request->data->nom_complet ?? '',
            'email' => $request->data->email ?? '',
            'role' => $request->data->role ?? '',
            'telephone' => $request->data->telephone ?? '',
            'adresse' => $request->data->adresse ?? '',
        ];

        try {
            $result = $this->clientService->createClient($data);
        } catch (Throwable $e) {
            $this->renderIndex([], $e->getMessage(), $data, []);
            return;
        }

        if ($result['ok'] !== true) {
            $this->renderIndex([], null, $result['values'], $result['errors']);
            return;
        }

        $id = (int) ($result['id'] ?? 0);
        if ($id > 0) {
            $this->app->redirect('/utilisateurs/' . $id);
            return;
        }

        $this->app->redirect('/utilisateurs');
    }

    public function detail(string $id): void
    {
        $client = null;
        $error = null;
        $clientId = (int) $id;

        try {
            $client = $this->clientService->getClientById($clientId);
            if ($client === null) {
                $error = "Client introuvable (ID {$clientId}).";
            }
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }

        $this->app->render('jirama/utilisateur/detail', [
            'sidebar_active' => 'utilisateurs',
            'sidebar_user' => null,
            'csrf_token' => $this->csrf->token(),
            'client' => $client,
            'clients_error' => $error,
        ]);
    }

    /**
     * @param array<int, array<string, mixed>> $clients
     * @param array<string, string> $formValues
     * @param array<string, string> $formErrors
     */
    private function renderIndex(array $clients = [], ?string $error = null, array $formValues = [], array $formErrors = []): void
    {
        $loadError = $error;
        if ($clients === [] && $error === null) {
            try {
                $clients = $this->clientService->listClients();
            } catch (Throwable $e) {
                $loadError = $e->getMessage();
            }
        } elseif ($clients === [] && $error !== null) {
            try {
                $clients = $this->clientService->listClients();
            } catch (Throwable $e) {
                // Keep the original form/db error visible.
            }
        }

        $this->app->render('jirama/utilisateurs', [
            'sidebar_active' => 'utilisateurs',
            'sidebar_user' => null,
            'csrf_token' => $this->csrf->token(),
            'clients' => $clients,
            'clients_error' => $loadError,
            'form_values' => $formValues,
            'form_errors' => $formErrors,
            'form_success' => null,
        ]);
    }
}
