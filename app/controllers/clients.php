<?php

function clientFormValues(): array
{
    $values = [];
    foreach (['nom', 'telephone', 'email', 'adresse'] as $field) {
        $value = $_POST[$field] ?? '';
        $values[$field] = is_string($value) ? trim($value) : '';
    }

    return $values;
}

function validateClientForm(array $values): ?string
{
    if ($values['nom'] === '' || strlen($values['nom']) > 100) {
        return 'Le nom est obligatoire et ne peut pas dépasser 100 caractères.';
    }

    if ($values['telephone'] === '' || strlen($values['telephone']) > 30) {
        return 'Le téléphone est obligatoire et ne peut pas dépasser 30 caractères.';
    }

    if (
        strlen($values['email']) > 254
        || $values['email'] !== '' && !filter_var($values['email'], FILTER_VALIDATE_EMAIL)
    ) {
        return 'Veuillez saisir une adresse e-mail valide de 254 caractères maximum.';
    }

    if (strlen($values['adresse']) > 255) {
        return 'L’adresse ne peut pas dépasser 255 caractères.';
    }

    return null;
}

function renderClientForm(
    string $title,
    string $view,
    array $values,
    ?int $clientId = null,
    ?string $error = null,
    bool $isOwnClientProfile = false
): void {
    renderPage($view, $title, 'main', [
        'formValues' => $values,
        'clientId' => $clientId,
        'error' => $error,
        'isOwnClientProfile' => $isOwnClientProfile,
    ]);
}

Flight::route('GET /clients', function () {
    $user = requireRole(['administrateur', 'gestionnaire']);

    $search = $_GET['q'] ?? '';
    $search = is_string($search) ? trim($search) : '';
    $filter = $_GET['filtre'] ?? '';
    $filter = is_string($filter) && in_array($filter, ['avec_commandes', 'sans_commandes'], true)
        ? $filter
        : '';
    $allowedSorts = ['nom', 'email', 'date_creation', 'nombre_commandes'];
    $sort = $_GET['tri'] ?? 'nom';
    $sort = is_string($sort) && in_array($sort, $allowedSorts, true) ? $sort : 'nom';
    $direction = $_GET['ordre'] ?? 'asc';
    $direction = is_string($direction) && in_array($direction, ['asc', 'desc'], true)
        ? $direction
        : 'asc';
    $requestedPage = $_GET['page'] ?? '1';
    $requestedPage = is_string($requestedPage) && ctype_digit($requestedPage)
        ? (int) $requestedPage
        : 1;
    $isUserClientView = $user['role'] === 'utilisateur';

    $database = Flight::app()->get('db');
    $result = Client::paginate(
        $database,
        $search,
        $filter,
        $sort,
        $direction,
        $requestedPage,
        $isUserClientView ? (int) $user['id'] : null
    );

    $query = [
        'q' => $search,
        'filtre' => $filter,
        'tri' => $sort,
        'ordre' => $direction,
    ];
    $sortLinks = [];
    foreach ($allowedSorts as $sortKey) {
        $sortLinks[$sortKey] = '/clients?' . http_build_query([
            ...$query,
            'tri' => $sortKey,
            'ordre' => $sort === $sortKey && $direction === 'asc' ? 'desc' : 'asc',
        ]);
    }

    $pageUrl = static function (int $page) use ($query): string {
        return '/clients?' . http_build_query([...$query, 'page' => $page]);
    };

    renderPage('clients/index.php', 'Clients', 'main', [
        'clients' => $result['clients'],
        'search' => $search,
        'filter' => $filter,
        'sort' => $sort,
        'direction' => $direction,
        'sortLinks' => $sortLinks,
        'totalClients' => $result['total'],
        'page' => $result['page'],
        'totalPages' => $result['totalPages'],
        'previousUrl' => $result['page'] > 1 ? $pageUrl($result['page'] - 1) : null,
        'nextUrl' => $result['page'] < $result['totalPages'] ? $pageUrl($result['page'] + 1) : null,
        'canManageClients' => !$isUserClientView,
        'isUserClientView' => $isUserClientView,
    ]);
});

Flight::route('GET /clients/nouveau', function () {
    requireRole(['administrateur', 'gestionnaire']);

    renderClientForm('Nouveau client', 'clients/form.php', [
        'nom' => '',
        'telephone' => '',
        'email' => '',
        'adresse' => '',
    ]);
});

Flight::route('POST /clients', function () {
    $user = requireRole(['administrateur', 'gestionnaire']);
    $values = clientFormValues();
    $values['utilisateur_id'] = null;

    if (!validCsrfToken()) {
        Flight::app()->response()->status(400);
        renderClientForm(
            'Nouveau client',
            'clients/form.php',
            $values,
            null,
            'Le formulaire a expiré. Veuillez réessayer.'
        );
        return;
    }

    $database = Flight::app()->get('db');
    $error = validateClientForm($values);
    if ($error !== null) {
        Flight::app()->response()->status(422);
        renderClientForm('Nouveau client', 'clients/form.php', $values, null, $error);
        return;
    }

    $clientId = AuditLog::transaction($database, function () use ($database, $user, $values): int {
        $clientId = Client::create($database, $values);
        AuditLog::record(
            $database,
            (int) $user['id'],
            'client.created',
            'client',
            $clientId,
            ['fields' => ['nom', 'telephone', 'email', 'adresse']]
        );

        return $clientId;
    });
    $_SESSION['flash_message'] = 'Le client a été créé.';
    Flight::redirect('/clients/' . $clientId);
});

Flight::route('GET /clients/@id/modifier', function ($id) {
    $user = requireRole(['administrateur', 'gestionnaire']);

    $clientId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $database = Flight::app()->get('db');
    if ($clientId === false) {
        renderNotFoundPage();
        return;
    }

    $isOwnClientProfile = $user['role'] === 'utilisateur';
    $client = $isOwnClientProfile
        ? Client::findByUserId($database, (int) $user['id'])
        : Client::findById($database, $clientId);
    if (!$client || (int) $client['id'] !== $clientId) {
        renderNotFoundPage();
        return;
    }

    renderClientForm(
        'Modifier le client',
        'clients/form.php',
        $client,
        (int) $clientId,
        null,
        $isOwnClientProfile
    );
});

Flight::route('POST /clients/@id/modifier', function ($id) {
    $user = requireRole(['administrateur', 'gestionnaire']);

    $clientId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $database = Flight::app()->get('db');
    if ($clientId === false) {
        renderNotFoundPage();
        return;
    }

    $isOwnClientProfile = $user['role'] === 'utilisateur';
    $client = $isOwnClientProfile
        ? Client::findByUserId($database, (int) $user['id'])
        : Client::findById($database, $clientId);
    if (!$client || (int) $client['id'] !== $clientId) {
        renderNotFoundPage();
        return;
    }

    $values = clientFormValues();
    $values['utilisateur_id'] = $client['utilisateur_id'];
    if (!validCsrfToken()) {
        Flight::app()->response()->status(400);
        renderClientForm(
            'Modifier le client',
            'clients/form.php',
            $values,
            (int) $clientId,
            'Le formulaire a expiré. Veuillez réessayer.',
            $isOwnClientProfile
        );
        return;
    }

    $error = validateClientForm($values);
    if ($error !== null) {
        Flight::app()->response()->status(422);
        renderClientForm(
            'Modifier le client',
            'clients/form.php',
            $values,
            (int) $clientId,
            $error,
            $isOwnClientProfile
        );
        return;
    }

    $changedFields = [];
    foreach (['nom', 'telephone', 'email', 'adresse'] as $field) {
        if (($client[$field] ?? null) !== ($values[$field] !== '' ? $values[$field] : null)) {
            $changedFields[] = $field;
        }
    }
    AuditLog::transaction($database, function () use (
        $database,
        $user,
        $clientId,
        $values,
        $changedFields
    ): void {
        Client::update($database, (int) $clientId, $values);
        AuditLog::record(
            $database,
            (int) $user['id'],
            'client.updated',
            'client',
            (int) $clientId,
            ['fields' => $changedFields]
        );
    });
    $_SESSION['flash_message'] = 'Le client a été modifié.';
    Flight::redirect('/clients/' . (int) $clientId);
});

Flight::route('POST /clients/@id/supprimer', function ($id) {
    $user = requireRole(['administrateur', 'gestionnaire']);

    $clientId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($clientId === false) {
        renderNotFoundPage();
        return;
    }

    if (!validCsrfToken()) {
        Flight::app()->response()->status(400);
        $database = Flight::app()->get('db');
        $client = Client::findById($database, $clientId);
        if (!$client) {
            renderNotFoundPage();
            return;
        }
        renderPage('clients/show.php', 'Fiche client', 'main', [
            'client' => $client,
            'orders' => Client::ordersWithLines($database, $clientId),
            'canManageClients' => true,
            'canEditClient' => true,
            'canDeleteClient' => $client['utilisateur_id'] === null,
            'error' => 'Le formulaire a expiré. Veuillez réessayer.',
        ]);
        return;
    }

    $database = Flight::app()->get('db');
    $client = Client::findById($database, $clientId);
    if (!$client) {
        renderNotFoundPage();
        return;
    }
    if ($client['utilisateur_id'] !== null) {
        Flight::app()->response()->status(409);
        renderPage('clients/show.php', 'Fiche client', 'main', [
            'client' => $client,
            'orders' => Client::ordersWithLines($database, $clientId),
            'canManageClients' => true,
            'canEditClient' => true,
            'canDeleteClient' => false,
            'error' => 'Cette fiche est liée à un compte utilisateur et ne peut pas être supprimée.',
        ]);
        return;
    }
    if (!Client::archive($database, $clientId, (int) $user['id'])) {
        renderNotFoundPage();
        return;
    }

    $_SESSION['flash_message'] = 'Le client a été déplacé dans la corbeille. Ses commandes restent associées.';
    Flight::redirect('/clients');
});

Flight::route('GET /clients/@id', function ($id) {
    $user = requireRole(['administrateur', 'gestionnaire']);

    $clientId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($clientId === false) {
        renderNotFoundPage();
        return;
    }

    $database = Flight::app()->get('db');
    if ($user['role'] === 'utilisateur') {
        $client = Client::findByUserId($database, (int) $user['id']);
        if (!$client || (int) $client['id'] !== $clientId) {
            renderNotFoundPage();
            return;
        }
    } else {
        $client = Client::findById($database, $clientId);
    }

    if (!$client) {
        renderNotFoundPage();
        return;
    }

    renderPage('clients/show.php', 'Fiche client', 'main', [
        'client' => $client,
        'orders' => Client::ordersWithLines($database, $clientId),
        'canManageClients' => $user['role'] !== 'utilisateur',
        'canEditClient' => true,
        'canDeleteClient' => $user['role'] !== 'utilisateur' && $client['utilisateur_id'] === null,
    ]);
});
