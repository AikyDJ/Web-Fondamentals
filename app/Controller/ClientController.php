<?php

declare(strict_types=1);

namespace App\Controller;

use App\Exceptions\ValidationException;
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
        $data = $this->formDataFromRequest();

        try {
            $clientId = $this->clientService->createClient($data);
        } catch (ValidationException $e) {
            $this->renderIndex([], null, $data, $e->getErrors());
            return;
        } catch (Throwable $e) {
            $this->renderIndex([], $e->getMessage(), $data, []);
            return;
        }

        if ($clientId > 0) {
            $this->app->redirect('/utilisateurs/' . $clientId);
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

    public function edit(string $id): void
    {
        $this->renderEdit((int) $id);
    }

    public function update(string $id): void
    {
        $clientId = (int) $id;
        $data = $this->formDataFromRequest();

        try {
            $this->clientService->updateClient($clientId, $data);
        } catch (ValidationException $e) {
            $this->renderEdit($clientId, $data, $e->getErrors());
            return;
        } catch (Throwable $e) {
            $this->renderEdit($clientId, $data, [], $e->getMessage());
            return;
        }

        $this->app->redirect('/utilisateurs/' . $clientId);
    }

    public function destroy(string $id): void
    {
        $clientId = (int) $id;

        try {
            $this->clientService->deleteClient($clientId);
        } catch (ValidationException $e) {
            $this->renderIndex([], implode(' ', $e->getErrors()));
            return;
        } catch (Throwable $e) {
            $this->renderIndex([], $e->getMessage());
            return;
        }

        $this->app->redirect('/utilisateurs');
    }

    /**
     * @return array<string, string>
     */
    private function formDataFromRequest(): array
    {
        $request = $this->app->request();

        return [
            'nom' => (string) ($request->data->nom ?? ''),
            'prenom' => (string) ($request->data->prenom ?? ''),
            'email' => (string) ($request->data->email ?? ''),
            'role' => (string) ($request->data->role ?? ''),
            'telephone' => (string) ($request->data->telephone ?? ''),
            'adresse' => (string) ($request->data->adresse ?? ''),
        ];
    }

    /**
     * @param array<string, string> $formValues
     * @param array<string, string> $formErrors
     */
    private function renderEdit(int $clientId, array $formValues = [], array $formErrors = [], ?string $error = null): void
    {
        $client = null;
        try {
            $client = $this->clientService->getClientById($clientId);
        } catch (Throwable $e) {
            $error = $error ?? $e->getMessage();
        }

        if ($client === null && $error === null) {
            $error = "Client introuvable (ID {$clientId}).";
        }

        if ($formValues === [] && $client !== null) {
            $formValues = [
                'nom' => (string) ($client['nom'] ?? ''),
                'prenom' => (string) ($client['prenom'] ?? ''),
                'email' => (string) ($client['email'] ?? ''),
                'role' => (string) ($client['role'] ?? ''),
                'telephone' => (string) ($client['telephone'] ?? ''),
                'adresse' => (string) ($client['adresse'] ?? ''),
            ];
        }

        $this->app->render('jirama/utilisateur/edit', [
            'sidebar_active' => 'utilisateurs',
            'sidebar_user' => null,
            'client' => $client,
            'client_id' => $clientId,
            'clients_error' => $error,
            'form_values' => $formValues,
            'form_errors' => $formErrors,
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
