<?php

function orderFormValues(): array
{
    $clientId = $_POST['client_id'] ?? '';
    $rawLines = $_POST['lignes'] ?? [];
    $lines = [];

    if (is_array($rawLines)) {
        foreach ($rawLines as $rawLine) {
            if (!is_array($rawLine)) {
                continue;
            }
            $productId = $rawLine['produit_id'] ?? '';
            $rawSeats = $rawLine['places'] ?? [];
            $seats = [];
            if (is_array($rawSeats)) {
                foreach ($rawSeats as $seat) {
                    $seats[] = is_string($seat) ? trim($seat) : '';
                }
            }
            $lines[] = [
                'produit_id' => is_string($productId) ? trim($productId) : '',
                'places' => $seats,
            ];
        }
    }

    return [
        'client_id' => is_string($clientId) ? trim($clientId) : '',
        'lignes' => $lines,
    ];
}

function validateOrderLines(array $lineValues): array
{
    $lines = [];
    $productIds = [];

    foreach ($lineValues as $line) {
        $productId = filter_var(
            $line['produit_id'],
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        if ($productId === false || !is_array($line['places']) || !$line['places']) {
            return ['error' => 'Choisissez un voyage et au moins un siège.'];
        }
        if (isset($productIds[$productId])) {
            return ['error' => 'Un même voyage ne peut apparaître qu’une fois dans une réservation.'];
        }

        $selectedSeats = [];
        foreach ($line['places'] as $seatValue) {
            $seatNumber = filter_var(
                $seatValue,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );
            if ($seatNumber === false || isset($selectedSeats[$seatNumber])) {
                return ['error' => 'La sélection des sièges est invalide.'];
            }
            $selectedSeats[$seatNumber] = true;
        }
        $productIds[$productId] = true;
        $lines[] = [
            'produit_id' => $productId,
            'quantite' => count($selectedSeats),
            'places' => array_keys($selectedSeats),
        ];
    }

    if (!$lines) {
        return ['error' => 'Ajoutez au moins un voyage à la réservation.'];
    }

    return ['lines' => $lines];
}

function renderOrderForm(
    string $title,
    array $values,
    array $products,
    array $clients,
    ?int $orderId = null,
    ?string $error = null
): void {
    $availableSeatsByProduct = Produit::availableSeatMap(
        Flight::app()->get('db'),
        $products,
        $orderId
    );
    renderPage('commandes/form.php', $title, 'main', [
        'formValues' => $values,
        'products' => $products,
        'clients' => $clients,
        'orderId' => $orderId,
        'availableSeatsByProduct' => $availableSeatsByProduct,
        'error' => $error,
    ]);
}

function orderDateIsValid(string $value): bool
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    $errors = DateTimeImmutable::getLastErrors();

    return $date !== false
        && ($errors === false || $errors['warning_count'] === 0 && $errors['error_count'] === 0)
        && $date->format('Y-m-d') === $value;
}

function renderOrderDetails(PDO $database, array $order, ?string $error = null): void
{
    $user = currentUser();
    $hasPayment = $order['paiement_id'] !== null;
    $deadline = $order['date_limite_paiement'];
    $isLate = !$hasPayment && $order['statut'] !== 'annulee'
        && $deadline !== null && $deadline < DateMetier::nowForDatabase();
    renderPage('commandes/show.php', 'Commande #' . (int) $order['id'], 'main', [
        'order' => $order,
        'orderLines' => Commande::lines($database, (int) $order['id']),
        'orderStatuses' => Commande::statuses(),
        'statusHistory' => Commande::statusHistory($database, (int) $order['id']),
        'payment' => Paiement::findByOrder($database, (int) $order['id']),
        'paymentStatus' => $hasPayment ? 'Payée' : ($isLate ? 'Impayée en retard' : 'Impayée'),
        'isPaymentLate' => $isLate,
        'canManageOrders' => in_array($user['role'], ['administrateur', 'gestionnaire'], true),
        'canEditOrder' => $order['statut'] === 'en_attente' && !$hasPayment,
        'canRecordPayment' => in_array($user['role'], ['administrateur', 'gestionnaire'], true)
            && !$hasPayment && $order['statut'] !== 'annulee'
            && (!$isLate || $deadline === null),
        'canCancelOrder' => $user['role'] === 'gestionnaire'
            && !$hasPayment && $order['statut'] !== 'annulee',
        'error' => $error,
    ]);
}

function orderVisibleToUser(PDO $database, array $user, array $order): bool
{
    if (in_array($user['role'], ['administrateur', 'gestionnaire'], true)) {
        return true;
    }

    $client = Client::findByUserId($database, (int) $user['id']);
    return $client !== null && (int) $order['client_id'] === (int) $client['id'];
}

function orderListQuery(array $query): string
{
    return '/commandes?' . http_build_query($query);
}

Flight::route('GET /commandes', function () {
    $user = requireRole(['administrateur', 'gestionnaire', 'utilisateur']);
    $database = Flight::app()->get('db');
    $search = $_GET['q'] ?? '';
    $search = is_string($search) ? trim($search) : '';
    $status = $_GET['statut'] ?? '';
    $statuses = Commande::statuses();
    $status = is_string($status) && array_key_exists($status, $statuses) ? $status : '';
    $paymentFilter = $_GET['paiement'] ?? '';
    $paymentFilter = is_string($paymentFilter)
        && in_array($paymentFilter, ['payee', 'impayee', 'en_retard'], true)
            ? $paymentFilter
            : '';
    $fromDate = $_GET['du'] ?? '';
    $fromDate = is_string($fromDate) ? trim($fromDate) : '';
    $toDate = $_GET['au'] ?? '';
    $toDate = is_string($toDate) ? trim($toDate) : '';
    $error = null;

    if ($fromDate !== '' && !orderDateIsValid($fromDate)) {
        $error = 'La date de début est invalide.';
        $fromDate = '';
    }
    if ($toDate !== '' && !orderDateIsValid($toDate)) {
        $error = 'La date de fin est invalide.';
        $toDate = '';
    }
    if ($fromDate !== '' && $toDate !== '' && $fromDate > $toDate) {
        $error = 'La date de début doit précéder la date de fin.';
        $fromDate = '';
        $toDate = '';
    }

    $sortOptions = ['date_commande', 'client', 'statut', 'total'];
    $sort = $_GET['tri'] ?? 'date_commande';
    $sort = is_string($sort) && in_array($sort, $sortOptions, true)
        ? $sort
        : 'date_commande';
    $direction = $_GET['ordre'] ?? 'desc';
    $direction = is_string($direction) && in_array($direction, ['asc', 'desc'], true)
        ? $direction
        : 'desc';
    $pageValue = $_GET['page'] ?? '1';
    $requestedPage = is_string($pageValue) && ctype_digit($pageValue)
        ? max(1, (int) $pageValue)
        : 1;
    $clientId = null;

    if ($user['role'] === 'utilisateur') {
        $client = Client::findByUserId($database, (int) $user['id']);
        $clientId = $client === null ? -1 : (int) $client['id'];
    }

    $result = Commande::paginate(
        $database,
        $search,
        $status,
        $fromDate,
        $toDate,
        $sort,
        $direction,
        $requestedPage,
        $clientId,
        $paymentFilter
    );
    $query = [
        'q' => $search,
        'statut' => $status,
        'paiement' => $paymentFilter,
        'du' => $fromDate,
        'au' => $toDate,
        'tri' => $sort,
        'ordre' => $direction,
    ];
    $sortLinks = [];
    foreach ($sortOptions as $sortKey) {
        $sortLinks[$sortKey] = orderListQuery([
            ...$query,
            'tri' => $sortKey,
            'ordre' => $sort === $sortKey && $direction === 'asc' ? 'desc' : 'asc',
        ]);
    }

    renderPage('commandes/index.php', 'Commandes', 'main', [
        'orders' => $result['orders'],
        'search' => $search,
        'filter' => $status,
        'paymentFilter' => $paymentFilter,
        'dateFrom' => $fromDate,
        'dateTo' => $toDate,
        'sort' => $sort,
        'direction' => $direction,
        'sortLinks' => $sortLinks,
        'total' => $result['total'],
        'page' => $result['page'],
        'totalPages' => $result['totalPages'],
        'previousUrl' => $result['page'] > 1
            ? orderListQuery([...$query, 'page' => $result['page'] - 1])
            : null,
        'nextUrl' => $result['page'] < $result['totalPages']
            ? orderListQuery([...$query, 'page' => $result['page'] + 1])
            : null,
        'canManageOrders' => in_array($user['role'], ['administrateur', 'gestionnaire'], true),
        'error' => $error,
    ]);
});

Flight::route('GET /commandes/nouveau', function () {
    $user = requireRole(['administrateur', 'gestionnaire', 'utilisateur']);
    $database = Flight::app()->get('db');
    $clients = [];
    $products = Produit::activeForOrders($database);
    $requestedProduct = $_GET['produit'] ?? '';
    $requestedProductId = is_string($requestedProduct)
        ? filter_var($requestedProduct, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
        : false;
    $selectedProductId = $requestedProductId !== false
        && in_array((int) $requestedProductId, array_map(
            static fn (array $product): int => (int) $product['id'],
            $products
        ), true)
            ? (string) $requestedProductId
            : '';
    $values = [
        'client_id' => '',
        'idempotency_token' => bin2hex(random_bytes(16)),
        'lignes' => [['produit_id' => $selectedProductId, 'places' => []]],
    ];

    if ($user['role'] === 'utilisateur') {
        $client = Client::findByUserId($database, (int) $user['id']);
        if (!$client) {
            Flight::app()->response()->status(409);
            renderOrderForm(
                'Nouvelle commande',
                $values,
                $products,
                $clients,
                null,
                'Aucune fiche client n’est liée à votre compte. Contactez un gestionnaire.'
            );
            return;
        }
        $values['client_id'] = (string) $client['id'];
    } else {
        $clients = Client::forSelect($database);
    }

    renderOrderForm(
        'Nouvelle commande',
        $values,
        $products,
        $clients
    );
});

Flight::route('POST /commandes', function () {
    $user = requireRole(['administrateur', 'gestionnaire', 'utilisateur']);
    $database = Flight::app()->get('db');
    $values = orderFormValues();
    $submittedToken = $_POST['idempotency_token'] ?? '';
    $idempotencyToken = is_string($submittedToken)
        && preg_match('/^[a-f0-9]{32}$/', $submittedToken) === 1
            ? $submittedToken
            : bin2hex(random_bytes(16));
    $values['idempotency_token'] = $idempotencyToken;
    $clients = [];
    $clientId = null;

    if ($user['role'] === 'utilisateur') {
        $client = Client::findByUserId($database, (int) $user['id']);
        $clientId = $client === null ? null : (int) $client['id'];
        $values['client_id'] = $clientId === null ? '' : (string) $clientId;
    } else {
        $clients = Client::forSelect($database);
        $clientValue = filter_var(
            $values['client_id'],
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        if ($clientValue !== false && Client::findById($database, $clientValue)) {
            $clientId = $clientValue;
        }
    }

    $products = Produit::activeForOrders($database);
    if (!validCsrfToken()) {
        Flight::app()->response()->status(400);
        renderOrderForm(
            'Nouvelle commande',
            $values,
            $products,
            $clients,
            null,
            'Le formulaire a expiré. Veuillez réessayer.'
        );
        return;
    }

    $commandeErrors = Commande::valider($values);
    if ($commandeErrors) {
        $champ = array_key_first($commandeErrors);
        Flight::app()->response()->status(422);
        renderOrderForm(
            'Nouvelle commande',
            $values,
            $products,
            $clients,
            null,
            $champ . ' : ' . $commandeErrors[$champ]
        );
        return;
    }

    if ($clientId === null) {
        Flight::app()->response()->status(422);
        renderOrderForm(
            'Nouvelle commande',
            $values,
            $products,
            $clients,
            null,
            'Veuillez choisir un client existant.'
        );
        return;
    }

    $existingOrder = Commande::findByIdempotencyToken($database, $idempotencyToken);
    if ($existingOrder !== null) {
        if ($user['role'] === 'utilisateur' && (int) $existingOrder['client_id'] !== $clientId) {
            Flight::app()->response()->status(409);
            renderOrderForm(
                'Nouvelle commande',
                $values,
                $products,
                $clients,
                null,
                'Cette soumission ne correspond pas à votre compte. Rechargez le formulaire.'
            );
            return;
        }
        $_SESSION['flash_message'] = 'Cette réservation a déjà été enregistrée.';
        Flight::redirect('/commandes/' . (int) $existingOrder['id']);
        return;
    }

    $validatedLines = validateOrderLines($values['lignes']);
    if (isset($validatedLines['error'])) {
        Flight::app()->response()->status(422);
        renderOrderForm(
            'Nouvelle commande',
            $values,
            $products,
            $clients,
            null,
            $validatedLines['error']
        );
        return;
    }

    try {
        $orderId = Commande::createWithLines(
            $database,
            $clientId,
            $validatedLines['lines'],
            (int) $user['id'],
            $idempotencyToken
        );
    } catch (InvalidArgumentException|DomainException $exception) {
        Flight::app()->response()->status(
            $exception instanceof DomainException ? 409 : 422
        );
        renderOrderForm(
            'Nouvelle commande',
            $values,
            $products,
            $clients,
            null,
            $exception->getMessage()
        );
        return;
    } catch (PDOException $exception) {
        $existingOrder = Commande::findByIdempotencyToken($database, $idempotencyToken);
        if ($existingOrder !== null) {
            $_SESSION['flash_message'] = 'Cette réservation a déjà été enregistrée.';
            Flight::redirect('/commandes/' . (int) $existingOrder['id']);
            return;
        }

        throw $exception;
    }

    Email::notifyReservation($database, (int) $orderId, 'reservation_confirmation');
    $_SESSION['flash_message'] = 'La commande a été créée.';
    Flight::redirect('/commandes/' . $orderId);
});

Flight::route('GET /commandes/@id/modifier', function ($id) {
    $user = requireRole(['administrateur', 'gestionnaire', 'utilisateur']);
    $orderId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $database = Flight::app()->get('db');
    $order = $orderId === false ? null : Commande::findById($database, $orderId);
    if (!$order || !orderVisibleToUser($database, $user, $order)) {
        renderNotFoundPage();
        return;
    }
    if ($order['statut'] !== 'en_attente' || $order['paiement_id'] !== null) {
        Flight::app()->response()->status(409);
        renderOrderDetails($database, $order, 'Seules les commandes en attente et impayées peuvent être modifiées.');
        return;
    }

    $lines = Commande::lines($database, (int) $orderId);
    $clients = in_array($user['role'], ['administrateur', 'gestionnaire'], true)
        ? Client::forSelect($database)
        : [];
    $products = Produit::activeForOrders(
        $database,
        array_column($lines, 'produit_id')
    );
    foreach ($lines as $index => $line) {
        $lines[$index]['places'] = $line['places'] === null
            ? []
            : array_map('intval', explode(',', $line['places']));
    }
    $values = [
        'client_id' => (string) $order['client_id'],
        'lignes' => array_map(static function (array $line): array {
        return [
            'produit_id' => (string) $line['produit_id'],
            'places' => $line['places'],
        ];
        }, $lines),
    ];

    renderOrderForm('Modifier la commande #' . (int) $orderId, $values, $products, $clients, (int) $orderId);
});

Flight::route('POST /commandes/@id/modifier', function ($id) {
    $user = requireRole(['administrateur', 'gestionnaire', 'utilisateur']);
    $orderId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $database = Flight::app()->get('db');
    $order = $orderId === false ? null : Commande::findById($database, $orderId);
    if (!$order || !orderVisibleToUser($database, $user, $order)) {
        renderNotFoundPage();
        return;
    }
    $lines = Commande::lines($database, (int) $orderId);
    $products = Produit::activeForOrders($database, array_column($lines, 'produit_id'));
    $clients = in_array($user['role'], ['administrateur', 'gestionnaire'], true)
        ? Client::forSelect($database)
        : [];
    $values = orderFormValues();
    $values['client_id'] = (string) $order['client_id'];
    if (!validCsrfToken()) {
        Flight::app()->response()->status(400);
        renderOrderForm(
            'Modifier la commande #' . (int) $orderId,
            $values,
            $products,
            $clients,
            (int) $orderId,
            'Le formulaire a expiré. Veuillez réessayer.'
        );
        return;
    }
    if ($order['statut'] !== 'en_attente' || $order['paiement_id'] !== null) {
        Flight::app()->response()->status(409);
        renderOrderDetails($database, $order, 'Seules les commandes en attente et impayées peuvent être modifiées.');
        return;
    }

    $validatedLines = validateOrderLines($values['lignes']);
    if (isset($validatedLines['error'])) {
        Flight::app()->response()->status(422);
        renderOrderForm(
            'Modifier la commande #' . (int) $orderId,
            $values,
            $products,
            $clients,
            (int) $orderId,
            $validatedLines['error']
        );
        return;
    }

    try {
        Commande::updatePendingLines(
            $database,
            (int) $orderId,
            $validatedLines['lines'],
            (int) $user['id']
        );
    } catch (InvalidArgumentException|DomainException $exception) {
        Flight::app()->response()->status(409);
        renderOrderForm(
            'Modifier la commande #' . (int) $orderId,
            $values,
            $products,
            $clients,
            (int) $orderId,
            $exception->getMessage()
        );
        return;
    }

    $_SESSION['flash_message'] = 'La commande a été modifiée.';
    Flight::redirect('/commandes/' . (int) $orderId);
});

Flight::route('POST /commandes/@id/statut', function ($id) {
    $orderId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $newStatus = $_POST['statut'] ?? '';
    if ($orderId === false || !is_string($newStatus)) {
        renderNotFoundPage();
        return;
    }
    $user = requireRole($newStatus === 'annulee'
        ? ['gestionnaire']
        : ['administrateur', 'gestionnaire']);
    if (!validCsrfToken()) {
        Flight::app()->response()->status(400);
        $error = 'Le formulaire a expiré. Veuillez réessayer.';
    } elseif (!Commande::changeStatus(
        Flight::app()->get('db'),
        (int) $orderId,
        $newStatus,
        $user['role'],
        (int) $user['id']
    )) {
        Flight::app()->response()->status(409);
        $error = 'Ce changement de statut n’est pas autorisé.';
    } else {
        if ($newStatus === 'confirmee' || $newStatus === 'annulee') {
            Email::notifyReservation(
                Flight::app()->get('db'),
                (int) $orderId,
                $newStatus === 'confirmee' ? 'reservation_confirmation' : 'reservation_annulation'
            );
        }
        $_SESSION['flash_message'] = 'Le statut de la commande a été mis à jour.';
        Flight::redirect('/commandes/' . (int) $orderId);
        return;
    }

    $database = Flight::app()->get('db');
    $order = Commande::findById($database, (int) $orderId);
    if (!$order) {
        renderNotFoundPage();
        return;
    }
    renderOrderDetails($database, $order, $error);
});

Flight::route('GET /commandes/@id', function ($id) {
    $user = requireRole(['administrateur', 'gestionnaire', 'utilisateur']);
    $orderId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $database = Flight::app()->get('db');
    $order = $orderId === false ? null : Commande::findById($database, $orderId);
    if (!$order || !orderVisibleToUser($database, $user, $order)) {
        renderNotFoundPage();
        return;
    }

    renderOrderDetails($database, $order);
});
