<?php

require dirname(__DIR__) . '/app/models/AuditLog.php';
require dirname(__DIR__) . '/app/models/DateMetier.php';
require dirname(__DIR__) . '/app/models/Utilisateur.php';
require dirname(__DIR__) . '/app/models/Preference.php';
require dirname(__DIR__) . '/app/models/Commande.php';
require dirname(__DIR__) . '/app/models/Client.php';
require dirname(__DIR__) . '/app/models/Produit.php';
require dirname(__DIR__) . '/app/models/Dashboard.php';

date_default_timezone_set('Indian/Antananarivo');

$database = new PDO('sqlite::memory:');
$database->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$database->exec('PRAGMA foreign_keys = ON');
$database->exec(file_get_contents(dirname(__DIR__) . '/database/schema.sql'));

$assert = static function (bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};

$assertThrows = static function (callable $operation, string $expectedMessage): void {
    try {
        $operation();
    } catch (Throwable $exception) {
        if (!str_contains($exception->getMessage(), $expectedMessage)) {
            throw new RuntimeException('Message inattendu : ' . $exception->getMessage());
        }

        return;
    }

    throw new RuntimeException('Une exception était attendue.');
};

$adminId = Utilisateur::create($database, 'Admin Test', 'admin@example.test', 'Secret123!', 'administrateur');
$clientUserId = Utilisateur::create($database, 'Client Test', 'client@example.test', 'Secret123!');

$assert(Preference::get($database, $clientUserId) === Preference::defaults(), 'Les préférences par défaut doivent être françaises et notifiées.');
Preference::save($database, $clientUserId, 'mg', false);
$preferences = Preference::get($database, $clientUserId);
$assert($preferences['langue'] === 'mg', 'La langue malgache doit être conservée.');
$assert($preferences['notifications'] === 0, 'La désactivation des notifications doit être conservée.');
$assertThrows(
    static fn () => Preference::save($database, $clientUserId, 'en', true),
    'Langue invalide'
);

$database->exec("INSERT INTO categories (nom) VALUES ('Test')");
$departure = DateMetier::now()->modify('+2 days')->format('Y-m-d H:i:s');
$database->prepare(
    'INSERT INTO produits (categorie_id, nom, prix, date_depart, places_totales, actif)
     VALUES (1, :nom, 10000, :date_depart, 5, 1)'
)->execute(['nom' => 'Voyage presque complet', 'date_depart' => $departure]);
$productId = (int) $database->lastInsertId();

$clientId = Client::create($database, [
    'nom' => 'Client sans historique',
    'telephone' => '',
    'email' => '',
    'adresse' => '',
    'utilisateur_id' => null,
]);
$clientWithOrderId = Client::create($database, [
    'nom' => 'Client avec historique',
    'telephone' => '',
    'email' => '',
    'adresse' => '',
    'utilisateur_id' => null,
]);
$linkedClientId = (int) Client::findByUserId($database, $clientUserId)['id'];

$firstToken = bin2hex(random_bytes(16));
$orderId = Commande::createWithLines(
    $database,
    $clientWithOrderId,
    [['produit_id' => $productId, 'quantite' => 4, 'places' => [1, 2, 3, 4]]],
    $adminId,
    $firstToken
);
$foundOrder = Commande::findByIdempotencyToken($database, $firstToken);
$assert((int) $foundOrder['id'] === $orderId, 'Le jeton d’idempotence doit retrouver la commande.');
$assert(Commande::findByIdempotencyToken($database, 'inexistant') === null, 'Un jeton inconnu ne doit rien retourner.');

$database->prepare(
    'UPDATE commandes SET date_limite_paiement = :deadline WHERE id = :id'
)->execute([
    'deadline' => DateMetier::now()->modify('-1 day')->format('Y-m-d H:i:s'),
    'id' => $orderId,
]);

$alerts = Dashboard::alerts($database);
$assert($alerts['lowStockCount'] === 1, 'Le voyage presque complet doit déclencher une alerte de stock.');
$assert($alerts['lateOrderCount'] === 1, 'La commande échue doit déclencher une alerte de retard.');

$assert(
    !Client::archive($database, $linkedClientId, $adminId),
    'Le client lié à un compte ne doit pas être archivable par l’application.'
);
$database->prepare('UPDATE clients SET deleted_at = CURRENT_TIMESTAMP WHERE id = :id')
    ->execute(['id' => $linkedClientId]);
$assertThrows(
    static fn () => Client::purge($database, $linkedClientId, $adminId),
    'compte utilisateur'
);
$assert(Client::restore($database, $linkedClientId), 'Le client lié doit être restaurable.');

$assert(Client::archive($database, $clientWithOrderId, $adminId), 'Le client historique doit être archivable.');
$assertThrows(
    static fn () => Client::purge($database, $clientWithOrderId, $adminId),
    'commandes'
);
$assert(Client::restore($database, $clientWithOrderId), 'Le client historique doit être restaurable.');

$assert(Client::archive($database, $clientId, $adminId), 'Le client sans historique doit être archivable.');
$assert(Client::purge($database, $clientId, $adminId), 'Le client sans historique doit être supprimé définitivement.');
$assert(Client::trashed($database) === [], 'Le client purgé ne doit plus apparaître dans la corbeille.');

$database->prepare(
    'INSERT INTO produits (categorie_id, nom, prix, date_depart, places_totales, actif)
     VALUES (1, :nom, 10000, :date_depart, 2, 1)'
)->execute(['nom' => 'Voyage sans réservation', 'date_depart' => $departure]);
$freeProductId = (int) $database->lastInsertId();

$assert(Produit::archive($database, $productId, $adminId), 'Le voyage réservé doit être archivable.');
$assertThrows(
    static fn () => Produit::purge($database, $productId, $adminId),
    'réservations'
);

$assert(Produit::archive($database, $freeProductId, $adminId), 'Le voyage libre doit être archivable.');
$assert(Produit::purge($database, $freeProductId, $adminId), 'Le voyage libre doit être supprimé définitivement.');

$audit = AuditLog::paginate($database, 1);
$actions = array_column($audit['entries'], 'action');
$assert(in_array('client.permanently_deleted', $actions, true), 'La suppression du client doit être journalisée.');
$assert(in_array('trip.permanently_deleted', $actions, true), 'La suppression du voyage doit être journalisée.');

echo "OK : préférences, alertes, suppressions définitives et idempotence.\n";
