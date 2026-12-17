<?php

function categoryFormValues(): array
{
    $name = $_POST['nom'] ?? '';

    return ['nom' => is_string($name) ? trim($name) : ''];
}

function renderCategoryForm(string $title, array $values, ?int $categoryId = null, ?string $error = null): void
{
    renderPage('categories/form.php', $title, 'main', [
        'formValues' => $values,
        'categoryId' => $categoryId,
        'error' => $error,
    ]);
}

function productFormValues(): array
{
    $values = [];
    foreach (['nom', 'description', 'prix', 'categorie_id', 'date_depart', 'places_totales'] as $field) {
        $value = $_POST[$field] ?? '';
        $values[$field] = is_string($value) ? trim($value) : '';
    }
    $values['actif'] = isset($_POST['actif']) && $_POST['actif'] === '1' ? '1' : '0';

    return $values;
}

function validateProductForm(PDO $database, array &$values, ?int $productId = null): ?string
{
    if ($values['nom'] === '' || strlen($values['nom']) > 120) {
        return 'Le nom est obligatoire et ne peut pas dépasser 120 caractères.';
    }

    if (strlen($values['description']) > 1000) {
        return 'La description ne peut pas dépasser 1 000 caractères.';
    }

    $price = filter_var($values['prix'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($price === false) {
        return 'Le tarif doit être un entier strictement supérieur à zéro ariary.';
    }

    $categoryId = filter_var(
        $values['categorie_id'],
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
    if ($categoryId === false || !Produit::categoryExists($database, $categoryId)) {
        return 'Veuillez choisir une catégorie existante.';
    }

    $departure = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $values['date_depart']);
    $dateErrors = DateTimeImmutable::getLastErrors();
    if (
        $departure === false
        || $departure->format('Y-m-d\TH:i') !== $values['date_depart']
        || $dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0)
    ) {
        return 'Veuillez indiquer une date et une heure de départ valides.';
    }

    $seatCapacity = filter_var(
        $values['places_totales'],
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
    if ($seatCapacity === false) {
        return 'Le nombre de places doit être un entier supérieur à zéro.';
    }
    if (
        $productId !== null
        && $seatCapacity < Produit::maxActiveSeatNumber($database, $productId)
    ) {
        return 'Le nombre de places ne peut pas être inférieur à un siège déjà réservé.';
    }

    $values['date_depart'] = $departure->format('Y-m-d H:i:s');
    $values['places_totales'] = (int) $seatCapacity;

    return null;
}

function renderProductForm(
    string $title,
    array $values,
    array $categories,
    ?int $productId = null,
    ?string $error = null
): void {
    renderPage('produits/form.php', $title, 'main', [
        'formValues' => $values,
        'categories' => $categories,
        'productId' => $productId,
        'error' => $error,
    ]);
}

function cataloguePaginationUrl(string $path, array $query, int $page): string
{
    return $path . '?' . http_build_query([...$query, 'page' => $page]);
}

function catalogueRequestedPage(): int
{
    $page = $_GET['page'] ?? '1';

    return is_string($page) && ctype_digit($page) ? max(1, (int) $page) : 1;
}

Flight::route('GET /corbeille', function () {
    requireRole(['administrateur', 'gestionnaire']);
    $database = Flight::app()->get('db');

    renderPage('trash/index.php', 'Corbeille', 'main', [
        'trashedClients' => Client::trashed($database),
        'trashedProducts' => Produit::trashed($database),
    ]);
});

Flight::route('POST /corbeille/clients/@id/restaurer', function ($id) {
    $user = requireRole(['administrateur', 'gestionnaire']);
    $clientId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $database = Flight::app()->get('db');

    if ($clientId === false) {
        renderNotFoundPage();
        return;
    }
    if (!validCsrfToken()) {
        Flight::app()->response()->status(400);
        renderPage('trash/index.php', 'Corbeille', 'main', [
            'trashedClients' => Client::trashed($database),
            'trashedProducts' => Produit::trashed($database),
            'error' => 'Le formulaire a expiré. Veuillez réessayer.',
        ]);
        return;
    }
    if (!Client::restore($database, $clientId, (int) $user['id'])) {
        renderNotFoundPage();
        return;
    }

    $_SESSION['flash_message'] = 'La fiche client a été restaurée.';
    Flight::redirect('/corbeille');
});

Flight::route('POST /corbeille/voyages/@id/restaurer', function ($id) {
    $user = requireRole(['administrateur', 'gestionnaire']);
    $productId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $database = Flight::app()->get('db');

    if ($productId === false) {
        renderNotFoundPage();
        return;
    }
    if (!validCsrfToken()) {
        Flight::app()->response()->status(400);
        renderPage('trash/index.php', 'Corbeille', 'main', [
            'trashedClients' => Client::trashed($database),
            'trashedProducts' => Produit::trashed($database),
            'error' => 'Le formulaire a expiré. Veuillez réessayer.',
        ]);
        return;
    }
    if (!Produit::restore($database, $productId, (int) $user['id'])) {
        renderNotFoundPage();
        return;
    }

    $_SESSION['flash_message'] = 'Le voyage a été restauré, mais reste désactivé.';
    Flight::redirect('/corbeille');
});

Flight::route('POST /corbeille/clients/@id/supprimer', function ($id) {
    $user = requireRole(['administrateur']);
    $clientId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $database = Flight::app()->get('db');

    if ($clientId === false) {
        renderNotFoundPage();
        return;
    }
    if (!validCsrfToken()) {
        Flight::app()->response()->status(400);
        renderPage('trash/index.php', 'Corbeille', 'main', [
            'trashedClients' => Client::trashed($database),
            'trashedProducts' => Produit::trashed($database),
            'error' => 'Le formulaire a expiré. Veuillez réessayer.',
        ]);
        return;
    }

    try {
        $deleted = Client::purge($database, $clientId, (int) $user['id']);
    } catch (DomainException $exception) {
        Flight::app()->response()->status(409);
        renderPage('trash/index.php', 'Corbeille', 'main', [
            'trashedClients' => Client::trashed($database),
            'trashedProducts' => Produit::trashed($database),
            'error' => $exception->getMessage(),
        ]);
        return;
    }

    if (!$deleted) {
        renderNotFoundPage();
        return;
    }

    $_SESSION['flash_message'] = 'La fiche client a été supprimée définitivement.';
    Flight::redirect('/corbeille');
});

Flight::route('POST /corbeille/voyages/@id/supprimer', function ($id) {
    $user = requireRole(['administrateur']);
    $productId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $database = Flight::app()->get('db');

    if ($productId === false) {
        renderNotFoundPage();
        return;
    }
    if (!validCsrfToken()) {
        Flight::app()->response()->status(400);
        renderPage('trash/index.php', 'Corbeille', 'main', [
            'trashedClients' => Client::trashed($database),
            'trashedProducts' => Produit::trashed($database),
            'error' => 'Le formulaire a expiré. Veuillez réessayer.',
        ]);
        return;
    }

    try {
        $deleted = Produit::purge($database, $productId, (int) $user['id']);
    } catch (DomainException $exception) {
        Flight::app()->response()->status(409);
        renderPage('trash/index.php', 'Corbeille', 'main', [
            'trashedClients' => Client::trashed($database),
            'trashedProducts' => Produit::trashed($database),
            'error' => $exception->getMessage(),
        ]);
        return;
    }

    if (!$deleted) {
        renderNotFoundPage();
        return;
    }

    $_SESSION['flash_message'] = 'Le voyage a été supprimé définitivement.';
    Flight::redirect('/corbeille');
});

Flight::route('GET /admin/journal', function () {
    requireRole(['administrateur']);
    $database = Flight::app()->get('db');

    $pageValue = $_GET['page'] ?? '1';
    $page = is_string($pageValue) && ctype_digit($pageValue) ? max(1, (int) $pageValue) : 1;

    $actionValue = $_GET['action'] ?? '';
    $action = is_string($actionValue) ? trim($actionValue) : '';

    $actorValue = $_GET['utilisateur'] ?? '';
    $actor = is_string($actorValue) && ctype_digit($actorValue) ? (int) $actorValue : null;

    $dateValue = $_GET['date'] ?? '';
    $date = is_string($dateValue) ? trim($dateValue) : '';
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
        $date = '';
    }

    $filters = [
        'action' => $action,
        'actor' => $actor,
        'date' => $date,
    ];
    $result = AuditLog::paginate($database, $page, $filters);

    $query = array_filter(
        [
            'action' => $action,
            'utilisateur' => $actor === null ? '' : (string) $actor,
            'date' => $date,
        ],
        static fn (string $value): bool => $value !== ''
    );
    $pageUrl = static function (int $targetPage) use ($query): string {
        $parameters = $query;
        if ($targetPage > 1) {
            $parameters['page'] = (string) $targetPage;
        }

        return '/admin/journal' . ($parameters ? '?' . http_build_query($parameters) : '');
    };

    renderPage('admin/audit_log.php', 'Journal des changements', 'main', [
        'auditEntries' => $result['entries'],
        'auditTotal' => $result['total'],
        'auditActions' => AuditLog::actions($database),
        'auditActors' => AuditLog::actors($database),
        'auditActionFilter' => $action,
        'auditActorFilter' => $actor === null ? '' : (string) $actor,
        'auditDateFilter' => $date,
        'page' => $result['page'],
        'totalPages' => $result['totalPages'],
        'previousUrl' => $result['page'] > 1 ? $pageUrl($result['page'] - 1) : null,
        'nextUrl' => $result['page'] < $result['totalPages']
            ? $pageUrl($result['page'] + 1)
            : null,
    ]);
});

Flight::route('GET /categories', function () {
    requireRole(['administrateur', 'gestionnaire']);

    $search = $_GET['q'] ?? '';
    $search = is_string($search) ? trim($search) : '';
    $result = Categorie::paginate(
        Flight::app()->get('db'),
        $search,
        catalogueRequestedPage()
    );
    $query = ['q' => $search];

    renderPage('categories/index.php', 'Catégories', 'main', [
        'categories' => $result['categories'],
        'search' => $search,
        'total' => $result['total'],
        'page' => $result['page'],
        'totalPages' => $result['totalPages'],
        'previousUrl' => $result['page'] > 1
            ? cataloguePaginationUrl('/categories', $query, $result['page'] - 1)
            : null,
        'nextUrl' => $result['page'] < $result['totalPages']
            ? cataloguePaginationUrl('/categories', $query, $result['page'] + 1)
            : null,
    ]);
});

Flight::route('GET /categories/nouveau', function () {
    requireRole(['administrateur', 'gestionnaire']);
    renderCategoryForm('Nouvelle catégorie', ['nom' => '']);
});

Flight::route('POST /categories', function () {
    $user = requireRole(['administrateur', 'gestionnaire']);
    $values = categoryFormValues();

    if (!validCsrfToken()) {
        Flight::app()->response()->status(400);
        renderCategoryForm('Nouvelle catégorie', $values, null, 'Le formulaire a expiré. Veuillez réessayer.');
        return;
    }
    if ($values['nom'] === '' || strlen($values['nom']) > 100) {
        Flight::app()->response()->status(422);
        renderCategoryForm(
            'Nouvelle catégorie',
            $values,
            null,
            'Le nom est obligatoire et ne peut pas dépasser 100 caractères.'
        );
        return;
    }

    $database = Flight::app()->get('db');
    if (Categorie::nameExists($database, $values['nom'])) {
        Flight::app()->response()->status(422);
        renderCategoryForm('Nouvelle catégorie', $values, null, 'Cette catégorie existe déjà.');
        return;
    }

    $categoryId = AuditLog::transaction($database, function () use ($database, $user, $values): int {
        $categoryId = Categorie::create($database, $values['nom']);
        AuditLog::record(
            $database,
            (int) $user['id'],
            'category.created',
            'categorie',
            $categoryId
        );

        return $categoryId;
    });
    $_SESSION['flash_message'] = 'La catégorie a été créée.';
    Flight::redirect('/categories/' . $categoryId);
});

Flight::route('GET /categories/@id/modifier', function ($id) {
    requireRole(['administrateur', 'gestionnaire']);
    $categoryId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $category = $categoryId === false
        ? null
        : Categorie::findById(Flight::app()->get('db'), $categoryId);

    if (!$category) {
        renderNotFoundPage();
        return;
    }

    renderCategoryForm('Modifier la catégorie', $category, (int) $categoryId);
});

Flight::route('POST /categories/@id/modifier', function ($id) {
    $user = requireRole(['administrateur', 'gestionnaire']);
    $categoryId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $values = categoryFormValues();
    $database = Flight::app()->get('db');
    $category = $categoryId === false ? null : Categorie::findById($database, $categoryId);

    if (!$category) {
        renderNotFoundPage();
        return;
    }
    if (!validCsrfToken()) {
        Flight::app()->response()->status(400);
        renderCategoryForm(
            'Modifier la catégorie',
            $values,
            (int) $categoryId,
            'Le formulaire a expiré. Veuillez réessayer.'
        );
        return;
    }
    if ($values['nom'] === '' || strlen($values['nom']) > 100) {
        Flight::app()->response()->status(422);
        renderCategoryForm(
            'Modifier la catégorie',
            $values,
            (int) $categoryId,
            'Le nom est obligatoire et ne peut pas dépasser 100 caractères.'
        );
        return;
    }
    if (Categorie::nameExists($database, $values['nom'], (int) $categoryId)) {
        Flight::app()->response()->status(422);
        renderCategoryForm(
            'Modifier la catégorie',
            $values,
            (int) $categoryId,
            'Cette catégorie existe déjà.'
        );
        return;
    }

    $changed = $category['nom'] !== $values['nom'];
    AuditLog::transaction($database, function () use (
        $database,
        $user,
        $categoryId,
        $values,
        $changed
    ): void {
        Categorie::update($database, (int) $categoryId, $values['nom']);
        if ($changed) {
            AuditLog::record(
                $database,
                (int) $user['id'],
                'category.updated',
                'categorie',
                (int) $categoryId,
                ['fields' => ['nom']]
            );
        }
    });
    $_SESSION['flash_message'] = 'La catégorie a été modifiée.';
    Flight::redirect('/categories/' . (int) $categoryId);
});

Flight::route('POST /categories/@id/supprimer', function ($id) {
    $user = requireRole(['administrateur', 'gestionnaire']);
    $categoryId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($categoryId === false) {
        renderNotFoundPage();
        return;
    }
    if (!validCsrfToken()) {
        Flight::app()->response()->status(400);
        $error = 'Le formulaire a expiré. Veuillez réessayer.';
    } else {
        $error = null;
    }

    $database = Flight::app()->get('db');
    $category = Categorie::findById($database, (int) $categoryId);
    if (!$category) {
        renderNotFoundPage();
        return;
    }
    if ($error === null) {
        $deleted = AuditLog::transaction($database, function () use (
            $database,
            $user,
            $categoryId
        ): bool {
            if (!Categorie::deleteIfUnused($database, (int) $categoryId)) {
                return false;
            }
            AuditLog::record(
                $database,
                (int) $user['id'],
                'category.deleted',
                'categorie',
                (int) $categoryId
            );

            return true;
        });
        if (!$deleted) {
            Flight::app()->response()->status(409);
            $error = 'Cette catégorie contient des produits et ne peut pas être supprimée.';
        }
    }
    if ($error !== null) {
        renderPage('categories/show.php', 'Catégorie', 'main', [
            'category' => $category,
            'categoryProducts' => Categorie::products($database, (int) $categoryId),
            'error' => $error,
        ]);
        return;
    }

    $_SESSION['flash_message'] = 'La catégorie a été supprimée.';
    Flight::redirect('/categories');
});

Flight::route('GET /categories/@id', function ($id) {
    requireRole(['administrateur', 'gestionnaire']);
    $categoryId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $database = Flight::app()->get('db');
    $category = $categoryId === false ? null : Categorie::findById($database, $categoryId);

    if (!$category) {
        renderNotFoundPage();
        return;
    }

    renderPage('categories/show.php', 'Catégorie', 'main', [
        'category' => $category,
        'categoryProducts' => Categorie::products($database, (int) $categoryId),
    ]);
});

Flight::route('GET /produits', function () {
    $user = currentUser();
    $canManage = $user !== null && in_array(
        $user['role'],
        ['administrateur', 'gestionnaire'],
        true
    );

    $search = $_GET['q'] ?? '';
    $search = is_string($search) ? trim($search) : '';
    $categoryValue = $_GET['categorie'] ?? '';
    $categoryId = is_string($categoryValue)
        ? filter_var($categoryValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
        : false;
    $categoryId = $categoryId === false ? null : (int) $categoryId;
    $status = $_GET['etat'] ?? '';
    $status = $canManage && is_string($status) && in_array($status, ['actif', 'inactif'], true)
        ? $status
        : '';
    $stockFilter = $_GET['stock'] ?? '';
    $stockFilter = is_string($stockFilter) && $stockFilter === 'bas' ? 'bas' : '';
    $allowedSorts = ['nom', 'categorie', 'prix', 'actif'];
    $sort = $_GET['tri'] ?? 'nom';
    $sort = is_string($sort) && in_array($sort, $allowedSorts, true) ? $sort : 'nom';
    $direction = $_GET['ordre'] ?? 'asc';
    $direction = is_string($direction) && in_array($direction, ['asc', 'desc'], true)
        ? $direction
        : 'asc';

    $database = Flight::app()->get('db');
    $result = Produit::paginate(
        $database,
        $search,
        $categoryId,
        $status,
        $sort,
        $direction,
        catalogueRequestedPage(),
        $canManage,
        $stockFilter
    );
    $query = [
        'q' => $search,
        'categorie' => $categoryId ?? '',
        'etat' => $status,
        'stock' => $stockFilter,
        'tri' => $sort,
        'ordre' => $direction,
    ];
    $sortLinks = [];
    foreach ($allowedSorts as $sortKey) {
        $sortLinks[$sortKey] = '/produits?' . http_build_query([
            ...$query,
            'tri' => $sortKey,
            'ordre' => $sort === $sortKey && $direction === 'asc' ? 'desc' : 'asc',
        ]);
    }

    renderPage('produits/index.php', 'Voyages', 'main', [
        'products' => $result['products'],
        'categories' => Categorie::all($database),
        'search' => $search,
        'selectedCategoryId' => $categoryId,
        'productStatus' => $status,
        'stockFilter' => $stockFilter,
        'sort' => $sort,
        'direction' => $direction,
        'sortLinks' => $sortLinks,
        'total' => $result['total'],
        'page' => $result['page'],
        'totalPages' => $result['totalPages'],
        'previousUrl' => $result['page'] > 1
            ? cataloguePaginationUrl('/produits', $query, $result['page'] - 1)
            : null,
        'nextUrl' => $result['page'] < $result['totalPages']
            ? cataloguePaginationUrl('/produits', $query, $result['page'] + 1)
            : null,
        'canManageCatalog' => $canManage,
    ]);
});

Flight::route('GET /produits/nouveau', function () {
    requireRole(['administrateur', 'gestionnaire']);
    renderProductForm('Nouveau voyage', [
        'nom' => '',
        'description' => '',
        'prix' => '',
        'categorie_id' => '',
        'date_depart' => '',
        'places_totales' => '',
        'actif' => '1',
    ], Categorie::all(Flight::app()->get('db')));
});

Flight::route('POST /produits', function () {
    $user = requireRole(['administrateur', 'gestionnaire']);
    $database = Flight::app()->get('db');
    $values = productFormValues();
    $categories = Categorie::all($database);

    if (!validCsrfToken()) {
        Flight::app()->response()->status(400);
        renderProductForm(
            'Nouveau voyage',
            $values,
            $categories,
            null,
            'Le formulaire a expiré. Veuillez réessayer.'
        );
        return;
    }
    $error = validateProductForm($database, $values);
    if ($error !== null) {
        Flight::app()->response()->status(422);
        renderProductForm('Nouveau voyage', $values, $categories, null, $error);
        return;
    }

    $values['categorie_id'] = (int) $values['categorie_id'];
    $values['prix'] = (int) $values['prix'];
    $values['actif'] = (int) $values['actif'];
    $productId = AuditLog::transaction($database, function () use ($database, $user, $values): int {
        $productId = Produit::create($database, $values);
        AuditLog::record(
            $database,
            (int) $user['id'],
            'trip.created',
            'produit',
            $productId,
            ['fields' => ['categorie_id', 'nom', 'prix', 'date_depart', 'places_totales']]
        );

        return $productId;
    });
    $_SESSION['flash_message'] = 'Le service a été créé.';
    Flight::redirect('/produits/' . $productId);
});

Flight::route('GET /produits/@id', function ($id) {
    $productId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $user = currentUser();
    $canManage = $user !== null && in_array(
        $user['role'],
        ['administrateur', 'gestionnaire'],
        true
    );
    $product = $productId === false
        ? null
        : Produit::findById(Flight::app()->get('db'), $productId);
    if (!$product || !$canManage && !(int) $product['actif']) {
        renderNotFoundPage();
        return;
    }

    renderPage('produits/show.php', 'Voyage', 'main', [
        'product' => $product,
        'canManageCatalog' => $canManage,
        'orderLineCount' => Produit::orderLineCount(
            Flight::app()->get('db'),
            (int) $productId
        ),
    ]);
});

Flight::route('GET /produits/@id/modifier', function ($id) {
    requireRole(['administrateur', 'gestionnaire']);
    $productId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $database = Flight::app()->get('db');
    $product = $productId === false ? null : Produit::findById($database, $productId);
    if (!$product) {
        renderNotFoundPage();
        return;
    }

    renderProductForm(
        'Modifier le voyage',
        [
            'nom' => $product['nom'],
            'description' => $product['description'] ?? '',
            'prix' => (string) $product['prix'],
            'categorie_id' => (string) $product['categorie_id'],
            'date_depart' => str_replace(' ', 'T', substr($product['date_depart'], 0, 16)),
            'places_totales' => (string) $product['places_totales'],
            'actif' => (string) $product['actif'],
        ],
        Categorie::all($database),
        (int) $productId
    );
});

Flight::route('POST /produits/@id/modifier', function ($id) {
    $user = requireRole(['administrateur', 'gestionnaire']);
    $productId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $database = Flight::app()->get('db');
    $product = $productId === false ? null : Produit::findById($database, $productId);
    if (!$product) {
        renderNotFoundPage();
        return;
    }
    $values = productFormValues();
    $categories = Categorie::all($database);

    if (!validCsrfToken()) {
        Flight::app()->response()->status(400);
        renderProductForm(
            'Modifier le voyage',
            $values,
            $categories,
            (int) $productId,
            'Le formulaire a expiré. Veuillez réessayer.'
        );
        return;
    }
    $error = validateProductForm($database, $values, (int) $productId);
    if ($error !== null) {
        Flight::app()->response()->status(422);
        renderProductForm('Modifier le voyage', $values, $categories, (int) $productId, $error);
        return;
    }

    $values['categorie_id'] = (int) $values['categorie_id'];
    $values['prix'] = (int) $values['prix'];
    $values['actif'] = (int) $values['actif'];
    $changedFields = [];
    foreach (['categorie_id', 'nom', 'description', 'prix', 'date_depart', 'places_totales', 'actif'] as $field) {
        if ((string) ($product[$field] ?? '') !== (string) $values[$field]) {
            $changedFields[] = $field;
        }
    }
    AuditLog::transaction($database, function () use (
        $database,
        $user,
        $productId,
        $values,
        $changedFields
    ): void {
        Produit::update($database, (int) $productId, $values);
        if ($changedFields) {
            AuditLog::record(
                $database,
                (int) $user['id'],
                'trip.updated',
                'produit',
                (int) $productId,
                ['fields' => $changedFields]
            );
        }
    });
    $_SESSION['flash_message'] = 'Le service a été modifié.';
    Flight::redirect('/produits/' . (int) $productId);
});

Flight::route('POST /produits/@id/etat', function ($id) {
    $user = requireRole(['administrateur', 'gestionnaire']);
    $productId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $activeValue = $_POST['actif'] ?? '';
    if ($productId === false || !is_string($activeValue) || !in_array($activeValue, ['0', '1'], true)) {
        renderNotFoundPage();
        return;
    }
    $database = Flight::app()->get('db');
    $product = Produit::findById($database, (int) $productId);
    if (!$product) {
        renderNotFoundPage();
        return;
    }
    if (!validCsrfToken()) {
        Flight::app()->response()->status(400);
        renderPage('produits/show.php', 'Voyage', 'main', [
            'product' => $product,
            'canManageCatalog' => true,
            'orderLineCount' => Produit::orderLineCount($database, (int) $productId),
            'error' => 'Le formulaire a expiré. Veuillez réessayer.',
        ]);
        return;
    }

    $changed = AuditLog::transaction($database, function () use (
        $database,
        $user,
        $productId,
        $activeValue
    ): bool {
        if (!Produit::setActive($database, (int) $productId, (int) $activeValue)) {
            return false;
        }
        AuditLog::record(
            $database,
            (int) $user['id'],
            'trip.status_changed',
            'produit',
            (int) $productId,
            ['actif' => (int) $activeValue]
        );

        return true;
    });
    if (!$changed) {
        renderNotFoundPage();
        return;
    }
    $_SESSION['flash_message'] = $activeValue === '1' ? 'Le service a été réactivé.' : 'Le service a été désactivé.';
    Flight::redirect('/produits/' . (int) $productId);
});

Flight::route('POST /produits/@id/supprimer', function ($id) {
    $user = requireRole(['administrateur', 'gestionnaire']);
    $productId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($productId === false) {
        renderNotFoundPage();
        return;
    }
    if (!validCsrfToken()) {
        Flight::app()->response()->status(400);
        $error = 'Le formulaire a expiré. Veuillez réessayer.';
    } else {
        $error = null;
    }

    $database = Flight::app()->get('db');
    $product = Produit::findById($database, (int) $productId);
    if (!$product) {
        renderNotFoundPage();
        return;
    }
    if ($error === null && !Produit::archive($database, (int) $productId, (int) $user['id'])) {
        renderNotFoundPage();
        return;
    }
    if ($error !== null) {
        renderPage('produits/show.php', 'Voyage', 'main', [
            'product' => $product,
            'canManageCatalog' => true,
            'orderLineCount' => Produit::orderLineCount($database, (int) $productId),
            'error' => $error,
        ]);
        return;
    }

    $_SESSION['flash_message'] = 'Le voyage a été déplacé dans la corbeille; son historique de réservation est conservé.';
    Flight::redirect('/produits');
});
