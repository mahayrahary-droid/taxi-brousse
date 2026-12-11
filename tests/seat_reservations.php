<?php

require dirname(__DIR__) . '/app/config/migrate.php';
require dirname(__DIR__) . '/app/models/AuditLog.php';
require dirname(__DIR__) . '/app/models/Categorie.php';
require dirname(__DIR__) . '/app/models/Client.php';
require dirname(__DIR__) . '/app/models/DateMetier.php';
require dirname(__DIR__) . '/app/models/Produit.php';
require dirname(__DIR__) . '/app/models/Commande.php';
require dirname(__DIR__) . '/app/models/Paiement.php';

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

$legacyDatabase = new PDO('sqlite::memory:');
$legacyDatabase->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$legacyDatabase->exec('PRAGMA foreign_keys = ON');
$legacyDatabase->exec(
    "CREATE TABLE utilisateurs (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        nom TEXT NOT NULL,
        email TEXT NOT NULL UNIQUE COLLATE NOCASE,
        mot_de_passe TEXT NOT NULL,
        role TEXT NOT NULL DEFAULT 'utilisateur'
            CHECK (role IN ('administrateur', 'gestionnaire', 'utilisateur')),
        date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    );
    CREATE TABLE clients (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        nom TEXT NOT NULL,
        telephone TEXT,
        email TEXT,
        adresse TEXT,
        utilisateur_id INTEGER,
        date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE RESTRICT
    );
    CREATE TABLE categories (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        nom TEXT NOT NULL UNIQUE COLLATE NOCASE
    );
    CREATE TABLE produits (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        categorie_id INTEGER NOT NULL,
        nom TEXT NOT NULL,
        description TEXT,
        prix INTEGER NOT NULL CHECK (prix >= 0),
        actif INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1)),
        FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE RESTRICT
    );
    CREATE TABLE commandes (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        client_id INTEGER NOT NULL,
        date_commande TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        statut TEXT NOT NULL DEFAULT 'en_attente'
            CHECK (statut IN ('en_attente', 'confirmee', 'annulee')),
        FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE
    );
    CREATE TABLE lignes_commande (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        commande_id INTEGER NOT NULL,
        produit_id INTEGER NOT NULL,
        quantite INTEGER NOT NULL CHECK (quantite > 0),
        prix_unitaire INTEGER NOT NULL CHECK (prix_unitaire >= 0),
        FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE CASCADE,
        FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE RESTRICT
    );
    INSERT INTO utilisateurs (nom, email, mot_de_passe, role)
        VALUES ('Utilisateur migration', 'migration@example.test', 'hash', 'utilisateur');
    INSERT INTO categories (nom) VALUES ('Trajets existants');
    INSERT INTO produits (categorie_id, nom, prix)
        VALUES (1, 'Trajet déjà réservé', 12000);
    INSERT INTO clients (nom, telephone) VALUES ('Client existant', '0340000000');
    INSERT INTO commandes (client_id, statut) VALUES (1, 'en_attente');
    INSERT INTO lignes_commande (commande_id, produit_id, quantite, prix_unitaire)
        VALUES (1, 1, 2, 12000)"
);
migrateDatabase($legacyDatabase, dirname(__DIR__) . '/database/schema.sql');
$assert(
    (int) $legacyDatabase->query('SELECT places_totales FROM produits WHERE id = 1')->fetchColumn() === 2,
    'Migrating an existing trip must allocate capacity for its active reservations.'
);
$assert(
    (int) $legacyDatabase->query('SELECT COUNT(*) FROM places_reservees WHERE active = 1')->fetchColumn() === 2,
    'Migrating an existing reservation must assign its seats.'
);
$assert(
    $legacyDatabase->query('SELECT date_limite_paiement FROM commandes WHERE id = 1')->fetchColumn() === null,
    'The migration must not invent a payment deadline for a legacy reservation.'
);
$assert(
    (int) $legacyDatabase->query('SELECT prix_unitaire FROM lignes_commande WHERE commande_id = 1')->fetchColumn() === 12000
    && $legacyDatabase->query('SELECT statut FROM commandes WHERE id = 1')->fetchColumn() === 'en_attente',
    'Migration must preserve the historical order status and line price.'
);
$assert(
    (int) $legacyDatabase->query('SELECT COUNT(*) FROM paiements')->fetchColumn() === 0,
    'The migration must not create artificial payments.'
);
for ($run = 0; $run < 3; $run++) {
    migrateDatabase($legacyDatabase, dirname(__DIR__) . '/database/schema.sql');
    $assert(
        (int) $legacyDatabase->query('SELECT COUNT(*) FROM places_reservees WHERE active = 1')->fetchColumn() === 2,
        'Repeating the migration must not duplicate seat assignments.'
    );
}
$assert(
    $legacyDatabase->query('PRAGMA foreign_key_check')->fetch(PDO::FETCH_ASSOC) === false,
    'The migrated database must pass its foreign-key check.'
);
$assert(
    (int) $legacyDatabase->query(
        "SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = 'audit_logs'"
    )->fetchColumn() === 1,
    'Migrating a legacy database must create the audit history table.'
);
$assert(
    in_array('deleted_at', array_column(
        $legacyDatabase->query('PRAGMA table_info(clients)')->fetchAll(PDO::FETCH_ASSOC),
        'name'
    ), true),
    'Migrating a legacy database must add the client archive timestamp.'
);
$assert(
    in_array('deleted_at', array_column(
        $legacyDatabase->query('PRAGMA table_info(produits)')->fetchAll(PDO::FETCH_ASSOC),
        'name'
    ), true),
    'Migrating a legacy database must add the trip archive timestamp.'
);
$legacyDatabase->exec("INSERT INTO utilisateurs (nom, email, mot_de_passe, role) VALUES ('Gestionnaire migré', 'manager.migration@example.test', 'hash', 'gestionnaire')");
$legacyManagerId = (int) $legacyDatabase->lastInsertId();
$legacyPaymentId = Paiement::register($legacyDatabase, 1, $legacyManagerId);
$assert(
    Paiement::receipt($legacyDatabase, $legacyPaymentId) !== null
    && $legacyDatabase->query('PRAGMA foreign_key_check')->fetch(PDO::FETCH_ASSOC) === false,
    'The migrated payment relation must remain usable after rebuilding the legacy orders table.'
);

$invalidLegacyDatabase = new PDO('sqlite::memory:');
$invalidLegacyDatabase->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$invalidLegacyDatabase->exec('CREATE TABLE produits (id INTEGER PRIMARY KEY, prix INTEGER NOT NULL)');
$invalidLegacyDatabase->exec('INSERT INTO produits (prix) VALUES (0)');
$invalidLegacyPricesRejected = false;
try {
    migrateDatabase($invalidLegacyDatabase, dirname(__DIR__) . '/database/schema.sql');
} catch (RuntimeException) {
    $invalidLegacyPricesRejected = true;
}
$assert(
    $invalidLegacyPricesRejected
    && (int) $invalidLegacyDatabase->query('SELECT COUNT(*) FROM produits WHERE prix = 0')->fetchColumn() === 1
    && (int) $invalidLegacyDatabase->query("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = 'paiements'")->fetchColumn() === 0,
    'The migration must stop without changing data when an old departure has an invalid price.'
);

$departure = DateMetier::now()->modify('+1 day')->setTime(8, 0)->format('Y-m-d H:i:s');
$categoryId = Categorie::create($database, 'Départs de test');
$productId = Produit::create($database, [
    'categorie_id' => $categoryId,
    'nom' => 'Antananarivo – Toamasina',
    'description' => '',
    'prix' => 12000,
    'date_depart' => $departure,
    'places_totales' => 3,
    'actif' => 1,
]);
$database->exec("INSERT INTO clients (nom, telephone) VALUES ('Client de test', '0340000000')");
$clientId = (int) $database->lastInsertId();
$database->exec("INSERT INTO utilisateurs (nom, email, mot_de_passe, role) VALUES ('Gestionnaire test', 'manager@example.test', 'hash', 'gestionnaire')");
$managerId = (int) $database->lastInsertId();
$database->exec("INSERT INTO utilisateurs (nom, email, mot_de_passe, role) VALUES ('Administrateur test', 'admin@example.test', 'hash', 'administrateur')");
$adminId = (int) $database->lastInsertId();
$database->exec("INSERT INTO utilisateurs (nom, email, mot_de_passe, role) VALUES ('Utilisateur test', 'user@example.test', 'hash', 'utilisateur')");
$regularUserId = (int) $database->lastInsertId();

$orderId = Commande::createWithLines($database, $clientId, [[
    'produit_id' => $productId,
    'quantite' => 2,
    'places' => [1, 3],
]]);
$createdOrder = Commande::findById($database, $orderId);
$assert($createdOrder['statut'] === 'confirmee', 'A new reservation must be confirmed automatically.');
$assert($createdOrder['date_limite_paiement'] === $departure, 'A departure sooner than 48 hours must set the payment deadline.');
$capacityUpdateRejected = false;
try {
    $database->prepare('UPDATE produits SET places_totales = 2 WHERE id = ?')->execute([$productId]);
} catch (PDOException) {
    $capacityUpdateRejected = true;
}
$assert($capacityUpdateRejected, 'The database must not reduce capacity below a reserved seat number.');
$availableSeats = Produit::availableSeatMap($database, Produit::activeForOrders($database));
$assert($availableSeats[$productId] === [2], 'A reserved seat must not be offered again.');

try {
    Commande::createWithLines($database, $clientId, [[
        'produit_id' => $productId,
        'quantite' => 1,
        'places' => [4],
    ]]);
    throw new RuntimeException('A seat outside the trip capacity was accepted.');
} catch (DomainException) {
    $assert((int) $database->query('SELECT COUNT(*) FROM commandes')->fetchColumn() === 1, 'An out-of-range seat must not create a reservation.');
}

try {
    Commande::createWithLines($database, $clientId, [[
        'produit_id' => $productId,
        'quantite' => 1,
        'places' => [3],
    ]]);
    throw new RuntimeException('An occupied seat was accepted.');
} catch (DomainException) {
    $assert((int) $database->query('SELECT COUNT(*) FROM commandes')->fetchColumn() === 1, 'A rejected reservation must roll back.');
}

Produit::update($database, $productId, [
    'categorie_id' => $categoryId,
    'nom' => 'Antananarivo – Toamasina',
    'description' => '',
    'prix' => 15000,
    'date_depart' => $departure,
    'places_totales' => 3,
    'actif' => 1,
]);
$assert((int) Commande::findById($database, $orderId)['total'] === 24000, 'Changing a trip price must not change the historical reservation total.');
$paymentId = Paiement::register($database, $orderId, $managerId);
$payment = Paiement::findByOrder($database, $orderId);
$assert($payment !== null && (int) $payment['montant'] === 24000, 'The full historic total must be registered as cash received.');
$assert($payment['mode'] === 'especes' && (int) $payment['enregistre_par'] === $managerId, 'The payment must record cash and its staff member.');
$receipt = Paiement::receipt($database, $paymentId);
$assert($receipt !== null && (int) $receipt['montant'] === 24000 && count($receipt['lines']) === 1, 'The receipt must show the paid total and order lines.');
$duplicatePaymentRejected = false;
try {
    Paiement::register($database, $orderId, $adminId);
} catch (DomainException) {
    $duplicatePaymentRejected = true;
}
$assert($duplicatePaymentRejected, 'A command must not accept a second payment.');
$assert(!Commande::changeStatus($database, $orderId, 'annulee', 'gestionnaire'), 'A paid command must not be cancelled.');
$paidCancelTriggerRejected = false;
try {
    $database->prepare("UPDATE commandes SET statut = 'annulee' WHERE id = :id")->execute(['id' => $orderId]);
} catch (PDOException) {
    $paidCancelTriggerRejected = true;
}
$assert($paidCancelTriggerRejected, 'SQLite must also reject cancellation of a paid command.');
$paidLinesImmutable = false;
try {
    $database->prepare('DELETE FROM lignes_commande WHERE commande_id = :id')->execute(['id' => $orderId]);
} catch (PDOException) {
    $paidLinesImmutable = true;
}
$assert($paidLinesImmutable, 'A paid command must keep its historical line prices and receipt total.');
$immutablePaymentRejected = false;
try {
    $database->exec('DELETE FROM paiements WHERE id = ' . $paymentId);
} catch (PDOException) {
    $immutablePaymentRejected = true;
}
$assert($immutablePaymentRejected, 'A payment record must not be deleted.');

$unpaidOrderId = Commande::createWithLines($database, $clientId, [[
    'produit_id' => $productId,
    'quantite' => 1,
    'places' => [2],
]]);
$unauthorizedPaymentRejected = false;
try {
    $database->prepare(
        "INSERT INTO paiements (commande_id, montant, mode, date_paiement, enregistre_par)
         VALUES (:order_id, 15000, 'especes', :paid_at, :user_id)"
    )->execute([
        'order_id' => $unpaidOrderId,
        'paid_at' => DateMetier::nowForDatabase(),
        'user_id' => $regularUserId,
    ]);
} catch (PDOException) {
    $unauthorizedPaymentRejected = true;
}
$assert($unauthorizedPaymentRejected, 'SQLite must reject a payment recorded by an ordinary user.');
$partialPaymentRejected = false;
try {
    $database->prepare(
        "INSERT INTO paiements (commande_id, montant, mode, date_paiement, enregistre_par)
         VALUES (:order_id, 1, 'especes', :paid_at, :user_id)"
    )->execute([
        'order_id' => $unpaidOrderId,
        'paid_at' => DateMetier::nowForDatabase(),
        'user_id' => $adminId,
    ]);
} catch (PDOException) {
    $partialPaymentRejected = true;
}
$assert($partialPaymentRejected, 'SQLite must reject a partial payment.');
$assert(!Commande::changeStatus($database, $unpaidOrderId, 'annulee', 'administrateur'), 'An administrator must not cancel an unpaid command.');
$assert(Commande::changeStatus($database, $unpaidOrderId, 'annulee', 'gestionnaire'), 'A manager can cancel an unpaid command.');
$assert(
    Produit::availableSeatMap($database, Produit::activeForOrders($database))[$productId] === [2],
    'Cancelling an unpaid reservation releases its seats while paid seats stay blocked.'
);

$newOrderId = Commande::createWithLines($database, $clientId, [[
    'produit_id' => $productId,
    'quantite' => 1,
    'places' => [2],
]]);
$assert(Commande::lines($database, $newOrderId)[0]['places'] === '2', 'Reservation details must show the selected seat.');

$farDeparture = DateMetier::now()->modify('+4 days')->setTime(8, 0)->format('Y-m-d H:i:s');
$farProductId = Produit::create($database, [
    'categorie_id' => $categoryId,
    'nom' => 'Antananarivo – Mahajanga',
    'description' => '',
    'prix' => 20000,
    'date_depart' => $farDeparture,
    'places_totales' => 1,
    'actif' => 1,
]);
$farOrderId = Commande::createWithLines($database, $clientId, [[
    'produit_id' => $farProductId,
    'quantite' => 1,
    'places' => [1],
]]);
$farOrder = Commande::findById($database, $farOrderId);
$expectedDeadline = DateMetier::parse($farOrder['date_commande'])->modify('+48 hours')->format('Y-m-d H:i:s');
$assert($farOrder['date_limite_paiement'] === $expectedDeadline, 'A distant departure must use the 48-hour payment limit.');
$database->prepare('UPDATE commandes SET date_limite_paiement = :deadline WHERE id = :id')->execute([
    'deadline' => DateMetier::now()->modify('-1 minute')->format('Y-m-d H:i:s'),
    'id' => $farOrderId,
]);
$lateOrders = Commande::paginate($database, '', '', '', '', 'date_commande', 'desc', 1, null, 'en_retard');
$assert($lateOrders['total'] === 1, 'An unpaid order past its deadline must appear in the late filter.');
$latePaymentRejected = false;
try {
    Paiement::register($database, $farOrderId, $managerId);
} catch (DomainException) {
    $latePaymentRejected = true;
}
$assert($latePaymentRejected, 'A payment past the maximum deadline must be rejected.');
$assert(Commande::findById($database, $farOrderId)['statut'] === 'confirmee', 'A late unpaid order must remain confirmed.');
$assert((int) $database->query('SELECT COUNT(*) FROM places_reservees WHERE produit_id = ' . $farProductId . ' AND active = 1')->fetchColumn() === 1, 'An overdue order must keep its seat blocked.');
$assert(Commande::changeStatus($database, $farOrderId, 'annulee', 'gestionnaire'), 'A manager can cancel the late unpaid order.');
$lateOrdersAfterCancellation = Commande::paginate($database, '', '', '', '', 'date_commande', 'desc', 1, null, 'en_retard');
$assert($lateOrdersAfterCancellation['total'] === 0, 'A cancelled order must no longer be reported as overdue.');

$zeroPriceRejected = false;
try {
    $database->prepare(
        'INSERT INTO produits (categorie_id, nom, prix, date_depart, places_totales)
         VALUES (:category_id, :name, 0, :departure, 1)'
    )->execute(['category_id' => $categoryId, 'name' => 'Prix nul', 'departure' => $farDeparture]);
} catch (PDOException) {
    $zeroPriceRejected = true;
}
$assert($zeroPriceRejected, 'SQLite must reject a departure with a zero price.');
$invalidDepartureRejected = false;
try {
    $database->prepare(
        'INSERT INTO produits (categorie_id, nom, prix, date_depart, places_totales)
         VALUES (:category_id, :name, 1000, :departure, 1)'
    )->execute([
        'category_id' => $categoryId,
        'name' => 'Date invalide',
        'departure' => '10/12/2026 08:00',
    ]);
} catch (PDOException) {
    $invalidDepartureRejected = true;
}
$assert($invalidDepartureRejected, 'SQLite must reject a departure outside the local timestamp format.');

$clientTotal = Client::paginate($database, '', '', 'nom', 'asc', 1)['total'];
$assert(Client::archive($database, $clientId), 'An unlinked client must be archivable.');
$assert(Client::findById($database, $clientId) === null, 'Archived clients must be hidden from regular lookups.');
$assert(
    (int) $database->query('SELECT COUNT(*) FROM commandes WHERE client_id = ' . $clientId)->fetchColumn() > 0,
    'Archiving a client must preserve its linked reservation history.'
);
$orderCountBeforeArchivedClientAttempt = (int) $database->query(
    'SELECT COUNT(*) FROM commandes'
)->fetchColumn();
try {
    Commande::createWithLines($database, $clientId, [[
        'produit_id' => $productId,
        'quantite' => 1,
        'places' => [1],
    ]]);
    throw new RuntimeException('An archived client was accepted for a new reservation.');
} catch (InvalidArgumentException $exception) {
    $assert(
        (int) $database->query('SELECT COUNT(*) FROM commandes')->fetchColumn()
            === $orderCountBeforeArchivedClientAttempt,
        'A new reservation for an archived client must be rolled back.'
    );
}
$assert(
    Client::paginate($database, '', '', 'nom', 'asc', 1)['total'] === $clientTotal - 1,
    'Archived clients must be excluded from the active list.'
);
$assert(Client::trashed($database)[0]['id'] === $clientId, 'Archived clients must appear in the trash.');
$assert(Client::restore($database, $clientId), 'An archived client must be restorable.');
$assert(
    (int) Client::findById($database, $clientId)['id'] === $clientId,
    'Restoring a client must make it visible again.'
);

$database->exec(
    "INSERT INTO utilisateurs (nom, email, mot_de_passe, role)
     VALUES ('Client lié', 'linked@example.test', 'hash', 'utilisateur')"
);
$linkedUserId = (int) $database->lastInsertId();
$linkedClientStatement = $database->prepare(
    'SELECT id FROM clients WHERE utilisateur_id = :user_id'
);
$linkedClientStatement->execute(['user_id' => $linkedUserId]);
$linkedClientId = (int) $linkedClientStatement->fetchColumn();
$assert(
    !Client::archive($database, $linkedClientId),
    'A user-linked client profile must not be archived.'
);

$assert(Produit::archive($database, $productId), 'A trip with reservation history must be archivable.');
$assert(Produit::findById($database, $productId) === null, 'Archived trips must be hidden from regular lookups.');
$assert(
    (int) $database->query(
        'SELECT COUNT(*) FROM lignes_commande WHERE produit_id = ' . $productId
    )->fetchColumn() > 0,
    'Archiving a trip must preserve its reservation lines.'
);
$assert(
    !in_array(
        $productId,
        array_map('intval', array_column(Produit::activeForOrders($database), 'id')),
        true
    ),
    'Archived trips must not be offered for new reservations.'
);
$assert(Produit::restore($database, $productId), 'An archived trip must be restorable.');
$restoredProduct = Produit::findById($database, $productId);
$assert($restoredProduct !== null && (int) $restoredProduct['actif'] === 0, 'Restored trips must stay inactive.');
$orderCountBeforeArchivedTripAttempt = (int) $database->query('SELECT COUNT(*) FROM commandes')->fetchColumn();
try {
    Commande::createWithLines($database, $clientId, [[
        'produit_id' => $productId,
        'quantite' => 1,
        'places' => [1],
    ]]);
    throw new RuntimeException('A restored but inactive trip was accepted for a new reservation.');
} catch (InvalidArgumentException $exception) {
    $assert(
        (int) $database->query('SELECT COUNT(*) FROM commandes')->fetchColumn()
            === $orderCountBeforeArchivedTripAttempt,
        'A non-active trip must not create a new reservation.'
    );
}

$auditCountBefore = AuditLog::paginate($database, 1)['total'];
AuditLog::record(
    $database,
    null,
    'test.changed',
    'test',
    1,
    ['fields' => ['nom'], 'password' => 'must-not-be-recorded']
);
$auditPage = AuditLog::paginate($database, 1);
$assert(
    $auditPage['total'] === $auditCountBefore + 1,
    'Important changes must be retained in the audit history.'
);
$assert(
    !array_key_exists('password', $auditPage['entries'][0]['details']),
    'Sensitive values must not be included in the audit history.'
);

echo "Seat reservation, cash payment, archive, restore and audit checks passed.\n";
