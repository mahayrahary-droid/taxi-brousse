<?php

Flight::route('GET /emails', function () {
    $user = requireLogin();
    $database = Flight::app()->get('db');
    Email::generateLatePaymentNotifications($database, (int) $user['id']);

    $category = $_GET['categorie'] ?? '';
    if (!is_string($category) || !in_array($category, ['', 'compte', 'reservation', 'paiement'], true)) {
        $category = '';
    }
    $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
    $result = Email::paginate($database, $user, $category, $page === false ? 1 : max(1, $page));
    renderPage('emails/index.php', 'Boîte de réception', 'main', $result + [
        'emailCategory' => $category,
    ]);
});

Flight::route('GET /emails/@id', function ($id) {
    $user = requireLogin();
    $emailId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $email = $emailId === false
        ? null
        : Email::findVisible(Flight::app()->get('db'), $user, (int) $emailId);
    if (!$email) {
        renderNotFoundPage();
        return;
    }

    renderPage('emails/show.php', $email['sujet'], 'main', ['email' => $email]);
});

Flight::route('POST /emails/@id/lire', function ($id) {
    $user = requireLogin();
    $emailId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($emailId === false) {
        renderNotFoundPage();
        return;
    }
    if (!validCsrfToken()) {
        Flight::app()->response()->status(400);
        $email = Email::findVisible(Flight::app()->get('db'), $user, (int) $emailId);
        if (!$email) {
            renderNotFoundPage();
            return;
        }
        renderPage('emails/show.php', $email['sujet'], 'main', [
            'email' => $email,
            'error' => 'Le formulaire a expiré. Veuillez réessayer.',
        ]);
        return;
    }

    $database = Flight::app()->get('db');
    if (!Email::markOwnAsRead($database, (int) $user['id'], (int) $emailId)) {
        renderNotFoundPage();
        return;
    }
    $_SESSION['flash_message'] = 'Le message a été marqué comme lu.';
    Flight::redirect('/emails/' . (int) $emailId);
});
