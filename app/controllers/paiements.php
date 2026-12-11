<?php

function renderPaymentConfirmation(PDO $database, array $order, ?string $error = null): void
{
    renderPage('paiements/confirm.php', 'Confirmer le paiement', 'main', [
        'order' => $order,
        'orderLines' => Commande::lines($database, (int) $order['id']),
        'error' => $error,
    ]);
}

Flight::route('GET /commandes/@id/paiement', function ($id) {
    requireRole(['administrateur', 'gestionnaire']);
    $orderId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $database = Flight::app()->get('db');
    $order = $orderId === false ? null : Commande::findById($database, (int) $orderId);
    if (!$order) {
        renderNotFoundPage();
        return;
    }
    if ($order['statut'] === 'annulee' || $order['paiement_id'] !== null) {
        Flight::app()->response()->status(409);
        renderOrderDetails(
            $database,
            $order,
            $order['paiement_id'] !== null
                ? 'Un paiement est déjà enregistré pour cette commande.'
                : 'Une commande annulée ne peut pas être payée.'
        );
        return;
    }
    if (
        $order['date_limite_paiement'] !== null
        && $order['date_limite_paiement'] < DateMetier::nowForDatabase()
    ) {
        Flight::app()->response()->status(409);
        renderOrderDetails($database, $order, 'Le délai de paiement est expiré. La commande doit être traitée par un gestionnaire.');
        return;
    }

    renderPaymentConfirmation($database, $order);
});

Flight::route('POST /commandes/@id/paiement', function ($id) {
    $user = requireRole(['administrateur', 'gestionnaire']);
    $orderId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $database = Flight::app()->get('db');
    $order = $orderId === false ? null : Commande::findById($database, (int) $orderId);
    if (!$order) {
        renderNotFoundPage();
        return;
    }
    if (!validCsrfToken()) {
        Flight::app()->response()->status(400);
        renderPaymentConfirmation($database, $order, 'Le formulaire a expiré. Veuillez réessayer.');
        return;
    }

    try {
        $paymentId = Paiement::register($database, (int) $orderId, (int) $user['id']);
    } catch (DomainException $exception) {
        Flight::app()->response()->status(409);
        $order = Commande::findById($database, (int) $orderId);
        renderOrderDetails($database, $order, $exception->getMessage());
        return;
    }

    Email::notifyPayment($database, (int) $paymentId);
    $_SESSION['flash_message'] = 'Le paiement en espèces a été enregistré.';
    Flight::redirect('/paiements/' . $paymentId . '/recu');
});

Flight::route('GET /paiements/@id/recu', function ($id) {
    $user = requireRole(['administrateur', 'gestionnaire', 'utilisateur']);
    $paymentId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $database = Flight::app()->get('db');
    $receipt = $paymentId === false ? null : Paiement::receipt($database, (int) $paymentId);
    if (!$receipt) {
        renderNotFoundPage();
        return;
    }
    if ($user['role'] === 'utilisateur') {
        $client = Client::findByUserId($database, (int) $user['id']);
        if ($client === null || (int) $receipt['client_id'] !== (int) $client['id']) {
            renderNotFoundPage();
            return;
        }
    }

    renderPage('paiements/receipt.php', 'Reçu de paiement', 'main', [
        'receipt' => $receipt,
    ]);
});
