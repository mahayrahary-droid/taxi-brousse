<?php

Flight::route('GET /api/v1/commandes', function () {
    $database = Flight::app()->get('db');
    $model = new CommandeModel();
    $search = $_GET['q'] ?? '';
    $status = $_GET['statut'] ?? '';
    $fromDate = $_GET['du'] ?? '';
    $toDate = $_GET['au'] ?? '';
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $limit = min(100, (int) ($_GET['limite'] ?? 20));
    $sort = $_GET['tri'] ?? 'date_commande';
    $direction = $_GET['ordre'] ?? 'desc';

    $liste = $model->lister(
        $database,
        $search,
        $status,
        $fromDate,
        $toDate,
        $sort,
        $direction,
        $page,
        $limit,
        null
    );
    $total = $model->compter(
        $database,
        $status,
        $fromDate,
        $toDate,
        null
    );

    Flight::json([
        'data' => $liste,
        'meta' => [
            'page' => $page,
            'limite' => $limit,
            'total' => $total,
        ],
    ]);
});

Flight::route('GET /api/v1/commandes/@id', function ($id) {
    $database = Flight::app()->get('db');
    $model = new CommandeModel();
    $order = $model->trouver($database, (int) $id);

    if ($order === null) {
        Flight::json(['erreur' => 'Commande introuvable'], 404);
        return;
    }

    Flight::json($order);
});

Flight::route('POST /api/v1/commandes', function () {
    $database = Flight::app()->get('db');
    $model = new CommandeModel();
    $data = json_decode(Flight::request()->getBody(), true);

    if (!is_array($data)) {
        Flight::json(['erreur' => 'Corps JSON invalide'], 400);
        return;
    }

    if (!isset($data['client_id']) || !is_numeric($data['client_id'])) {
        Flight::json(['erreur' => 'client_id est obligatoire'], 400);
        return;
    }

    $clientId = (int) $data['client_id'];
    $dateCommande = $data['date_commande'] ?? date('Y-m-d H:i:s');
    $dateLimitePaiement = $data['date_limite_paiement'] ?? '';
    $statut = $data['statut'] ?? 'en_attente';

    $orderId = $model->creer(
        $database,
        $clientId,
        $dateCommande,
        $dateLimitePaiement,
        $statut
    );

    Flight::response()->header('Location', "/api/v1/commandes/$orderId");
    Flight::json(['id' => $orderId], 201);
});

Flight::route('PUT /api/v1/commandes/@id', function ($id) {
    $database = Flight::app()->get('db');
    $model = new CommandeModel();
    $order = $model->trouver($database, (int) $id);

    if ($order === null) {
        Flight::json(['erreur' => 'Commande introuvable'], 404);
        return;
    }

    $data = json_decode(Flight::request()->getBody(), true);

    if (!is_array($data)) {
        Flight::json(['erreur' => 'Corps JSON invalide'], 400);
        return;
    }

    if ($model->modifier($database, (int) $id, $data)) {
        Flight::json(['id' => $id, 'statut' => $order['statut']]);
    } else {
        Flight::json(['erreur' => 'Aucune modification effectuée'], 400);
    }
});

Flight::route('DELETE /api/v1/commandes/@id', function ($id) {
    $database = Flight::app()->get('db');
    $model = new CommandeModel();

    if ($model->supprimer($database, (int) $id)) {
        Flight::status(204);
    } else {
        Flight::json(['erreur' => 'Commande introuvable'], 404);
    }
});

Flight::route('GET /api/v2/commandes', function () {
    $database = Flight::app()->get('db');
    $model = new CommandeModel();
    $liste = $model->lister(
        $database,
        $_GET['q'] ?? '',
        $_GET['statut'] ?? '',
        $_GET['du'] ?? '',
        $_GET['au'] ?? '',
        $_GET['tri'] ?? 'date_commande',
        $_GET['ordre'] ?? 'desc',
        max(1, (int) ($_GET['page'] ?? 1)),
        min(100, (int) ($_GET['limite'] ?? 20)),
        null
    );
    $total = $model->compter(
        $database,
        $_GET['statut'] ?? '',
        $_GET['du'] ?? '',
        $_GET['au'] ?? '',
        null
    );

    Flight::json([
        'data' => $liste,
        'meta' => [
            'page' => max(1, (int) ($_GET['page'] ?? 1)),
            'limite' => min(100, (int) ($_GET['limite'] ?? 20)),
            'total' => $total,
        ],
    ]);
});

Flight::route('GET /api/v2/commandes/@id', function ($id) {
    $database = Flight::app()->get('db');
    $model = new CommandeModel();
    $order = $model->trouver($database, (int) $id);

    if ($order === null) {
        Flight::json(['erreur' => 'Commande introuvable'], 404);
        return;
    }

    Flight::json($order);
});