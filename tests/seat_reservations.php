<?php

require dirname(__DIR__) . '/app/config/migrate.php';
require dirname(__DIR__) . '/app/models/Categorie.php';
require dirname(__DIR__) . '/app/models/Produit.php';
require dirname(__DIR__) . '/app/models/Commande.php';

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
        client_id INTEGER,
        date_commande TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        statut TEXT NOT NULL DEFAULT 'en_attente'
            CHECK (statut IN ('en_attente', 'confirmee', 'annulee')),
        FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE SET NULL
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

$departure = (new DateTimeImmutable('+1 day'))->setTime(8, 0)->format('Y-m-d H:i:s');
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

$orderId = Commande::createWithLines($database, $clientId, [[
    'produit_id' => $productId,
    'quantite' => 2,
    'places' => [1, 3],
]]);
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
Commande::updatePendingLines($database, $orderId, [[
    'produit_id' => $productId,
    'quantite' => 1,
    'places' => [2],
]]);
$assert((int) Commande::findById($database, $orderId)['total'] === 12000, 'Changing a trip price must not change an existing reservation price.');
$assert(Commande::changeStatus($database, $orderId, 'confirmee'), 'An awaiting reservation can be confirmed.');
$assert(Commande::changeStatus($database, $orderId, 'annulee'), 'A confirmed reservation can be cancelled.');
$assert(
    Produit::availableSeatMap($database, Produit::activeForOrders($database))[$productId] === [1, 2, 3],
    'Cancelling a reservation must release its seats.'
);

$newOrderId = Commande::createWithLines($database, $clientId, [[
    'produit_id' => $productId,
    'quantite' => 1,
    'places' => [2],
]]);
$assert(Commande::lines($database, $newOrderId)[0]['places'] === '2', 'Reservation details must show the selected seat.');

echo "Seat reservation checks passed.\n";
