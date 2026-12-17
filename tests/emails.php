<?php

require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/app/config/migrate.php';
require dirname(__DIR__) . '/app/models/AuditLog.php';
require dirname(__DIR__) . '/app/models/DateMetier.php';
require dirname(__DIR__) . '/app/models/Utilisateur.php';
require dirname(__DIR__) . '/app/models/Client.php';
require dirname(__DIR__) . '/app/models/Categorie.php';
require dirname(__DIR__) . '/app/models/Produit.php';
require dirname(__DIR__) . '/app/models/Commande.php';
require dirname(__DIR__) . '/app/models/Paiement.php';
require dirname(__DIR__) . '/app/models/Email.php';
require dirname(__DIR__) . '/app/models/Preference.php';
require dirname(__DIR__) . '/app/controllers/auth_helpers.php';

date_default_timezone_set('Indian/Antananarivo');

$database = new PDO('sqlite::memory:');
$database->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$database->exec('PRAGMA foreign_keys = ON');
$schema = dirname(__DIR__) . '/database/schema.sql';
migrateDatabase($database, $schema);
migrateDatabase($database, $schema);
Flight::set('db', $database);
require dirname(__DIR__) . '/app/controllers/emails.php';
$registeredRoutes = Flight::router()->getRoutes();
$emailRoutes = array_filter($registeredRoutes, static fn ($route): bool => str_starts_with($route->pattern, '/emails'));
$assertRoute = static function (string $method, string $pattern) use ($emailRoutes): bool {
    foreach ($emailRoutes as $route) {
        if ($route->pattern === $pattern && in_array($method, $route->methods, true)) {
            return true;
        }
    }
    return false;
};
if (!$assertRoute('GET', '/emails') || !$assertRoute('GET', '/emails/@id') || !$assertRoute('POST', '/emails/@id/lire')) {
    throw new RuntimeException('The inbox, detail and read routes must be registered.');
}
$routeCallback = static function (string $method, string $pattern) use ($emailRoutes): callable {
    foreach ($emailRoutes as $route) {
        if ($route->pattern === $pattern && in_array($method, $route->methods, true)) {
            return $route->callback;
        }
    }
    throw new RuntimeException('A requested email route callback is missing.');
};

$assert = static function (bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};

$insertAccount = static function (PDO $database, string $name, string $email, string $role): int {
    $statement = $database->prepare(
        'INSERT INTO utilisateurs (nom, email, mot_de_passe, role)
         VALUES (:name, :email, :password, :role)'
    );
    $statement->execute([
        'name' => $name,
        'email' => $email,
        'password' => password_hash('not-for-email', PASSWORD_DEFAULT),
        'role' => $role,
    ]);
    return (int) $database->lastInsertId();
};

$adminId = $insertAccount($database, 'Administrateur', 'admin@example.test', 'administrateur');
$managerId = $insertAccount($database, 'Gestionnaire', 'manager@example.test', 'gestionnaire');
$userAId = Utilisateur::create($database, 'Compte A', 'a@example.test', 'password-A');
$userBId = Utilisateur::create($database, 'Compte B', 'b@example.test', 'password-B');
$userA = ['id' => $userAId, 'role' => 'utilisateur'];
$userB = ['id' => $userBId, 'role' => 'utilisateur'];
$admin = ['id' => $adminId, 'role' => 'administrateur'];
$manager = ['id' => $managerId, 'role' => 'gestionnaire'];
$clientA = Client::findByUserId($database, $userAId);
$assert($clientA !== null, 'New user accounts should have their existing linked client profile.');

$categoryId = Categorie::create($database, 'E-mails de test');
$productId = Produit::create($database, [
    'categorie_id' => $categoryId,
    'nom' => 'Départ de test',
    'description' => '',
    'prix' => 12000,
    'date_depart' => DateMetier::now()->modify('+3 days')->format('Y-m-d H:i:s'),
    'places_totales' => 4,
    'actif' => 1,
]);

Email::notifyAccount($database, $userAId, 'compte_creation');
$accountMessage = $database->query(
    "SELECT id, destinataire_email FROM emails WHERE utilisateur_id = $userAId AND type = 'compte_creation'"
)->fetch(PDO::FETCH_ASSOC);
$assert($accountMessage && $accountMessage['destinataire_email'] === 'a@example.test', 'Account messages must snapshot the current destination address.');
Email::notifyAccount($database, $adminId, 'compte_creation');
Email::notifyAccount($database, $managerId, 'compte_creation');
Email::notifyAccount($database, $userBId, 'compte_creation');
$assert(Email::unreadCount($database, $adminId) === 4, 'The administrator unread badge must count only personal and admin-routed messages.');
$assert(Email::unreadCount($database, $managerId) === 1, 'The manager unread badge must count only personal messages.');
$managerMessageId = (int) $database->query(
    "SELECT id FROM emails WHERE utilisateur_id = $managerId AND type = 'compte_creation'"
)->fetchColumn();
$assert(Email::findVisible($database, $manager, $managerMessageId) !== null, 'A manager should be able to view their own message.');
$assert(Email::findVisible($database, $userA, $managerMessageId) === null, 'A user must not view a manager message.');

Utilisateur::updateProfile($database, $userAId, 'Compte A modifié', 'a.new@example.test');
Email::notifyAccount($database, $userAId, 'compte_modification');
Utilisateur::updatePassword($database, $userAId, 'new-password-A');
Email::notifyAccount($database, $userAId, 'mot_de_passe');
$latestDestination = $database->query(
    "SELECT destinataire_email FROM emails WHERE utilisateur_id = $userAId AND type = 'compte_modification'"
)->fetchColumn();
$assert($latestDestination === 'a.new@example.test', 'Account change messages must use the updated address.');

$orderId = Commande::createWithLines($database, (int) $clientA['id'], [[
    'produit_id' => $productId,
    'quantite' => 1,
    'places' => [1],
]]);
$order = Commande::findById($database, $orderId);
$assert($order && $order['statut'] === 'confirmee', 'The existing reservation creation must confirm the booking.');
Email::notifyReservation($database, $orderId, 'reservation_confirmation');
$assert((int) $database->query("SELECT COUNT(*) FROM emails WHERE type = 'reservation_confirmation' AND utilisateur_id = $userAId")->fetchColumn() === 1, 'A confirmed reservation should notify its linked user.');
$assert((int) $database->query("SELECT COUNT(*) FROM emails WHERE type = 'reservation_confirmation' AND utilisateur_id = $managerId")->fetchColumn() === 1, 'A confirmed reservation should also notify the managers.');
$assert((int) $database->query("SELECT COUNT(*) FROM emails WHERE type = 'reservation_confirmation' AND utilisateur_id = $adminId")->fetchColumn() === 0, 'Administrators must not receive operational reservation notifications.');

$reservationEmailId = (int) $database->query(
    "SELECT id FROM emails WHERE type = 'reservation_confirmation' AND utilisateur_id = $userAId"
)->fetchColumn();
$inboxRoute = $routeCallback('GET', '/emails');
$_SESSION = ['user_id' => $userAId];
$_GET = ['categorie' => 'reservation'];
$_SERVER['REQUEST_URI'] = '/emails?categorie=reservation';
ob_start();
$inboxRoute();
$inboxHtml = ob_get_clean();
$assert(str_contains($inboxHtml, 'Boîte de réception') && str_contains($inboxHtml, 'Votre réservation est confirmée'), 'The inbox route should render the signed-in user’s messages.');
$assert(!str_contains($inboxHtml, '/emails/' . $managerMessageId), 'A user inbox route must not expose another account message.');

$managerReadState = (int) $database->query("SELECT lu FROM emails WHERE id = $managerMessageId")->fetchColumn();
$_SESSION = ['user_id' => $adminId];
$_GET = [];
$_SERVER['REQUEST_URI'] = '/emails';
ob_start();
$inboxRoute();
$adminInboxHtml = ob_get_clean();
$assert(!str_contains($adminInboxHtml, '/emails/' . $managerMessageId), 'The administrator inbox route must not expose another account’s messages.');
$assert((int) $database->query("SELECT lu FROM emails WHERE id = $managerMessageId")->fetchColumn() === $managerReadState, 'Administrator consultation must not change another recipient’s read state.');

$detailRoute = $routeCallback('GET', '/emails/@id');
$_SESSION = ['user_id' => $userAId];
$_SERVER['REQUEST_URI'] = '/emails/' . $reservationEmailId;
ob_start();
$detailRoute((string) $reservationEmailId);
$detailHtml = ob_get_clean();
$assert(str_contains($detailHtml, 'Votre réservation est confirmée'), 'The detail route should display the message subject.');

$_SESSION = ['user_id' => $userBId];
$_SERVER['REQUEST_URI'] = '/emails/' . $reservationEmailId;
Flight::app()->response()->status(200);
ob_start();
$detailRoute((string) $reservationEmailId);
ob_end_clean();
$assert(Flight::app()->response()->status() === 404, 'The detail route must return 404 for another user’s message.');

$readRoute = $routeCallback('POST', '/emails/@id/lire');
$_SESSION = ['user_id' => $userAId, 'csrf_token' => 'route-csrf'];
$_POST = ['csrf_token' => 'route-csrf'];
$_SERVER['REQUEST_URI'] = '/emails/' . (int) $accountMessage['id'] . '/lire';
$readRoute((string) $accountMessage['id']);
$assert((int) Email::findVisible($database, $userA, (int) $accountMessage['id'])['lu'] === 1, 'The read route should mark the owner’s message as read after CSRF validation.');

$_SESSION = ['user_id' => $userAId, 'csrf_token' => 'route-csrf'];
$_POST = ['csrf_token' => 'wrong-csrf'];
$_SERVER['REQUEST_URI'] = '/emails/' . (int) $database->query(
    "SELECT id FROM emails WHERE utilisateur_id = $userAId AND type = 'compte_modification'"
)->fetchColumn() . '/lire';
Flight::app()->response()->status(200);
ob_start();
$readRoute((string) $database->query(
    "SELECT id FROM emails WHERE utilisateur_id = $userAId AND type = 'compte_modification'"
)->fetchColumn());
ob_end_clean();
$assert(Flight::app()->response()->status() === 400, 'The read route must reject a missing or invalid CSRF token.');
$assert(!Email::markOwnAsRead($database, $userBId, $reservationEmailId), 'Another user must not mark the recipient message as read.');
$assert(Email::findVisible($database, $userA, $reservationEmailId) !== null, 'A recipient should be able to view their own message.');
$assert(Email::findVisible($database, $userB, $reservationEmailId) === null, 'A different user must not be able to view the message by ID.');
$assert(Email::findVisible($database, $manager, $reservationEmailId) === null, 'A manager must not view another account message.');
$assert(Email::findVisible($database, $admin, $reservationEmailId) === null, 'An administrator must not view another account’s private message.');
$assert(!Email::markOwnAsRead($database, $userBId, $reservationEmailId), 'Another user must not mark the recipient message as read.');
$assert(!Email::markOwnAsRead($database, $adminId, $reservationEmailId), 'An administrator viewing another account message must not change its read state.');
$assert(Email::markOwnAsRead($database, $userAId, $reservationEmailId), 'A recipient should be able to mark their own message as read.');
$assert(Email::unreadCount($database, $userAId) === 2, 'The unread counter must count only the signed-in account’s messages.');
$assert(Email::paginate($database, $userA, '', 1)['total'] === 4, 'A user inbox must contain only that account’s messages.');
$assert(Email::paginate($database, $admin, '', 1)['total'] === 6, 'The administrator inbox should contain only the administrator’s own routed messages.');

$failedReservationCount = (int) $database->query(
    "SELECT COUNT(*) FROM emails WHERE type = 'reservation_confirmation'"
)->fetchColumn();
try {
    Commande::createWithLines($database, (int) $clientA['id'], [[
        'produit_id' => $productId,
        'quantite' => 1,
        'places' => [1],
    ]]);
    throw new RuntimeException('A second reservation for the occupied seat should fail.');
} catch (DomainException) {
    // The controller emits no message on a failed reservation.
}
$assert((int) $database->query("SELECT COUNT(*) FROM emails WHERE type = 'reservation_confirmation'")->fetchColumn() === $failedReservationCount, 'A failed reservation must not produce a confirmation message.');

$assert(Commande::changeStatus($database, $orderId, 'annulee', 'gestionnaire'), 'A manager should be able to cancel an unpaid reservation.');
Email::notifyReservation($database, $orderId, 'reservation_annulation');
$assert((int) $database->query("SELECT COUNT(*) FROM emails WHERE type = 'reservation_annulation' AND utilisateur_id = $userAId")->fetchColumn() === 1, 'A successful cancellation should notify the linked user.');
$assert((int) $database->query("SELECT COUNT(*) FROM emails WHERE type = 'reservation_annulation' AND utilisateur_id = $managerId")->fetchColumn() === 1, 'A successful cancellation should notify the managers.');
$assert((int) $database->query("SELECT COUNT(*) FROM places_reservees WHERE produit_id = $productId AND numero_place = 1 AND active = 0")->fetchColumn() === 1, 'Cancellation notifications must not alter the existing seat-release behavior.');

$paidOrderId = Commande::createWithLines($database, (int) $clientA['id'], [[
    'produit_id' => $productId,
    'quantite' => 1,
    'places' => [1],
]]);
$paymentId = Paiement::register($database, $paidOrderId, $managerId);
Email::notifyPayment($database, $paymentId);
$assert((int) $database->query("SELECT COUNT(*) FROM emails WHERE type = 'paiement_enregistre' AND utilisateur_id = $userAId")->fetchColumn() === 1, 'A successfully registered payment should notify the linked user.');
$assert((int) $database->query("SELECT COUNT(*) FROM emails WHERE type = 'paiement_enregistre' AND utilisateur_id = $managerId")->fetchColumn() === 1, 'A successfully registered payment should notify the managers.');

$paymentEmailCount = (int) $database->query("SELECT COUNT(*) FROM emails WHERE type = 'paiement_enregistre'")->fetchColumn();
try {
    Paiement::register($database, $paidOrderId, $managerId);
    throw new RuntimeException('A duplicate payment must fail.');
} catch (DomainException) {
    // The controller emits no message when payment registration fails.
}
$assert((int) $database->query("SELECT COUNT(*) FROM emails WHERE type = 'paiement_enregistre'")->fetchColumn() === $paymentEmailCount, 'A failed duplicate payment must not create a message.');

$lateOrderId = Commande::createWithLines($database, (int) $clientA['id'], [[
    'produit_id' => $productId,
    'quantite' => 1,
    'places' => [2],
]]);
$database->prepare('UPDATE commandes SET date_limite_paiement = :deadline WHERE id = :id')->execute([
    'deadline' => DateMetier::now()->modify('-1 hour')->format('Y-m-d H:i:s'),
    'id' => $lateOrderId,
]);
$lateInboxRoute = $routeCallback('GET', '/emails');
for ($visit = 0; $visit < 2; $visit++) {
    $_SESSION = ['user_id' => $userAId];
    $_GET = [];
    $_SERVER['REQUEST_URI'] = '/emails';
    ob_start();
    $lateInboxRoute();
    $lateInboxHtml = ob_get_clean();
}
$assert(str_contains($lateInboxHtml, 'retard de paiement'), 'Opening the inbox should detect and display overdue reservations.');
$assert((int) $database->query("SELECT COUNT(*) FROM emails WHERE type = 'paiement_retard' AND commande_id = $lateOrderId AND utilisateur_id = $userAId")->fetchColumn() === 1, 'Opening a user inbox repeatedly must create only one overdue notice per reservation.');
for ($visit = 0; $visit < 2; $visit++) {
    $_SESSION = ['user_id' => $managerId];
    $_GET = [];
    $_SERVER['REQUEST_URI'] = '/emails';
    ob_start();
    $lateInboxRoute();
    $managerLateInboxHtml = ob_get_clean();
}
$assert(str_contains($managerLateInboxHtml, 'retard de paiement'), 'Managers should see operational overdue payment notifications.');
$assert((int) $database->query("SELECT COUNT(*) FROM emails WHERE type = 'paiement_retard' AND commande_id = $lateOrderId AND utilisateur_id = $managerId")->fetchColumn() === 1, 'Opening a manager inbox repeatedly must create only one overdue notice per reservation.');
$_SESSION = ['user_id' => $adminId];
$_GET = [];
$_SERVER['REQUEST_URI'] = '/emails';
ob_start();
$lateInboxRoute();
$adminLateInboxHtml = ob_get_clean();
$assert(!str_contains($adminLateInboxHtml, 'retard de paiement'), 'Administrators must not receive operational late-payment notifications.');
$assert((int) $database->query("SELECT COUNT(*) FROM emails WHERE type = 'paiement_retard' AND utilisateur_id = $adminId")->fetchColumn() === 0, 'Administrators must not own late-payment notifications.');
$lateOrder = Commande::findById($database, $lateOrderId);
$assert($lateOrder['statut'] === 'confirmee', 'An overdue notice must not change the reservation status.');
$assert((int) $database->query("SELECT COUNT(*) FROM places_reservees WHERE ligne_commande_id IN (SELECT id FROM lignes_commande WHERE commande_id = $lateOrderId) AND active = 1")->fetchColumn() === 1, 'An overdue notice must not release reserved seats.');
$database->prepare('UPDATE commandes SET date_limite_paiement = :deadline WHERE id = :id')->execute([
    'deadline' => DateMetier::now()->modify('-1 hour')->format('Y-m-d H:i:s'),
    'id' => $paidOrderId,
]);
$database->prepare('UPDATE commandes SET date_limite_paiement = :deadline WHERE id = :id')->execute([
    'deadline' => DateMetier::now()->modify('-1 hour')->format('Y-m-d H:i:s'),
    'id' => $orderId,
]);
Email::generateLatePaymentNotifications($database, $userA);
Email::generateLatePaymentNotifications($database, $manager);
$assert((int) $database->query("SELECT COUNT(*) FROM emails WHERE type = 'paiement_retard'")->fetchColumn() === 2, 'Paid and cancelled reservations must not receive late-payment notices, and each recipient must have a single copy.');
$assert((int) $database->query("SELECT COUNT(*) FROM emails WHERE type = 'paiement_retard' AND commande_id <> $lateOrderId")->fetchColumn() === 0, 'Only the genuinely overdue reservation should produce notices.');

$unlinkedClientStatement = $database->prepare('INSERT INTO clients (nom, email) VALUES (:name, :email)');
$unlinkedClientStatement->execute(['name' => 'Sans compte', 'email' => 'no-account@example.test']);
$unlinkedClientId = (int) $database->lastInsertId();
$unlinkedOrderId = Commande::createWithLines($database, $unlinkedClientId, [[
    'produit_id' => $productId,
    'quantite' => 1,
    'places' => [3],
]]);
Email::notifyReservation($database, $unlinkedOrderId, 'reservation_confirmation');
$assert((int) $database->query("SELECT COUNT(*) FROM emails WHERE destinataire_email = 'no-account@example.test'")->fetchColumn() === 0, 'A client without a linked account must not receive an inbox message.');
$assert((int) $database->query("SELECT COUNT(*) FROM emails WHERE type = 'reservation_confirmation' AND utilisateur_id = $managerId")->fetchColumn() === 2, 'Managers should still be notified about reservations without a linked account.');

$database->exec("CREATE TRIGGER reject_email_insert BEFORE INSERT ON emails BEGIN SELECT RAISE(ABORT, 'test'); END");
$failureAccountId = Utilisateur::create($database, 'Compte sans notification', 'failure@example.test', 'password-C');
Email::notifyAccount($database, $failureAccountId, 'compte_creation');
$assert((bool) $database->query("SELECT 1 FROM utilisateurs WHERE id = $failureAccountId")->fetchColumn(), 'A notification insert failure must not roll back an account already created.');
$failureClient = Client::findByUserId($database, $userBId);
$failureOrderId = Commande::createWithLines($database, (int) $failureClient['id'], [[
    'produit_id' => $productId,
    'quantite' => 1,
    'places' => [4],
]]);
Email::notifyReservation($database, $failureOrderId, 'reservation_confirmation');
$assert(Commande::findById($database, $failureOrderId)['statut'] === 'confirmee', 'A notification insert failure must not affect a successful reservation.');
$assert(Commande::changeStatus($database, $failureOrderId, 'annulee', 'gestionnaire'), 'The test reservation should still be cancellable.');
Email::notifyReservation($database, $failureOrderId, 'reservation_annulation');
$assert(Commande::findById($database, $failureOrderId)['statut'] === 'annulee', 'A notification insert failure must not affect a successful cancellation.');
$secondProductId = Produit::create($database, [
    'categorie_id' => $categoryId,
    'nom' => 'Départ de paiement test',
    'description' => '',
    'prix' => 8000,
    'date_depart' => DateMetier::now()->modify('+4 days')->format('Y-m-d H:i:s'),
    'places_totales' => 1,
    'actif' => 1,
]);
$failurePaymentOrderId = Commande::createWithLines($database, (int) $failureClient['id'], [[
    'produit_id' => $secondProductId,
    'quantite' => 1,
    'places' => [1],
]]);
$failurePaymentId = Paiement::register($database, $failurePaymentOrderId, $managerId);
Email::notifyPayment($database, $failurePaymentId);
$assert(Paiement::findByOrder($database, $failurePaymentOrderId) !== null, 'A notification insert failure must not affect a successful payment.');
$database->exec('DROP TRIGGER reject_email_insert');

$_SESSION = ['csrf_token' => 'csrf-test'];
$_POST = ['csrf_token' => 'csrf-test'];
$assert(validCsrfToken(), 'The existing CSRF validator should accept a matching session token.');
$_POST['csrf_token'] = 'invalid';
$assert(!validCsrfToken(), 'The existing CSRF validator should reject a mismatched token.');
unset($_SESSION, $_POST);

$allContents = implode("\n", $database->query('SELECT sujet || char(10) || contenu FROM emails')->fetchAll(PDO::FETCH_COLUMN));
$assert(!str_contains($allContents, 'not-for-email') && !str_contains($allContents, 'password-A'), 'Messages must not contain password values.');
$xssMessage = $database->prepare(
    "INSERT INTO emails (utilisateur_id, destinataire_email, sujet, contenu, type, date_creation)
     VALUES (:user_id, :email, '<script>titre</script>', '<script>alert(1)</script>', 'compte_modification', :created_at)"
);
$xssMessage->execute([
    'user_id' => $userAId,
    'email' => 'a.new@example.test',
    'created_at' => DateMetier::nowForDatabase(),
]);
$xssEmailId = (int) $database->lastInsertId();
$_SESSION = ['user_id' => $userAId];
$_SERVER['REQUEST_URI'] = '/emails/' . $xssEmailId;
ob_start();
$detailRoute((string) $xssEmailId);
$xssHtml = ob_get_clean();
$assert(str_contains($xssHtml, '&lt;script&gt;alert(1)&lt;/script&gt;') && !str_contains($xssHtml, '<script>alert(1)</script>'), 'Message content must be escaped in the detail view.');

$emailCountBeforeMigration = (int) $database->query('SELECT COUNT(*) FROM emails')->fetchColumn();
migrateDatabase($database, $schema);
$assert((int) $database->query('SELECT COUNT(*) FROM emails')->fetchColumn() === $emailCountBeforeMigration, 'Repeating the migration must preserve simulated emails.');
$assert($database->query('PRAGMA foreign_key_check')->fetch(PDO::FETCH_ASSOC) === false, 'Email relations must pass the foreign-key check.');

echo "Simulated email checks passed.\n";
