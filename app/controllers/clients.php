<?php

Flight::route('GET /clients', function () {
    requireRole(['administrateur', 'gestionnaire', 'utilisateur']);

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

    $database = Flight::app()->get('db');
    $result = Client::paginate(
        $database,
        $search,
        $filter,
        $sort,
        $direction,
        $requestedPage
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
    ]);
});

Flight::route('GET /clients/@id', function ($id) {
    requireRole(['administrateur', 'gestionnaire', 'utilisateur']);

    $clientId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($clientId === false) {
        renderNotFoundPage();
        return;
    }

    $database = Flight::app()->get('db');
    $client = Client::findById($database, $clientId);
    if (!$client) {
        renderNotFoundPage();
        return;
    }

    renderPage('clients/show.php', 'Fiche client', 'main', [
        'client' => $client,
        'orders' => Client::ordersWithLines($database, $clientId),
    ]);
});
