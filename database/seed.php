<?php

$database = require dirname(__DIR__) . '/app/config/database.php';

function findOrCreateDemoUser(PDO $database, string $name, string $email, string $role): array
{
    $statement = $database->prepare('SELECT id, role FROM utilisateurs WHERE email = :email');
    $statement->execute(['email' => $email]);
    $existingUser = $statement->fetch();

    if ($existingUser) {
        if ($existingUser['role'] !== $role) {
            throw new RuntimeException(
                'Le compte ' . $email . ' existe déjà avec un rôle différent de ' . $role . '.'
            );
        }

        return ['id' => (int) $existingUser['id'], 'password' => null];
    }

    $password = bin2hex(random_bytes(10));
    $statement = $database->prepare(
        'INSERT INTO utilisateurs (nom, email, mot_de_passe, role)
         VALUES (:nom, :email, :mot_de_passe, :role)'
    );
    $statement->execute([
        'nom' => $name,
        'email' => $email,
        'mot_de_passe' => password_hash($password, PASSWORD_DEFAULT),
        'role' => $role,
    ]);

    return ['id' => (int) $database->lastInsertId(), 'password' => $password];
}

function findOrCreateDemoClient(
    PDO $database,
    string $name,
    string $phone,
    string $email,
    string $address,
    ?int $userId = null
): int {
    if ($userId !== null) {
        $statement = $database->prepare(
            'SELECT id, email FROM clients WHERE utilisateur_id = :utilisateur_id'
        );
        $statement->execute(['utilisateur_id' => $userId]);
        $linkedClient = $statement->fetch();
        if ($linkedClient) {
            if ($linkedClient['email'] === $email) {
                $update = $database->prepare(
                    'UPDATE clients
                     SET telephone = COALESCE(telephone, :telephone),
                         adresse = COALESCE(adresse, :adresse)
                     WHERE id = :id'
                );
                $update->execute([
                    'telephone' => $phone,
                    'adresse' => $address,
                    'id' => $linkedClient['id'],
                ]);
            }

            return (int) $linkedClient['id'];
        }
    }

    $statement = $database->prepare('SELECT id, utilisateur_id FROM clients WHERE email = :email');
    $statement->execute(['email' => $email]);
    $existingClient = $statement->fetch();

    if ($existingClient) {
        if (
            $userId !== null
            && $existingClient['utilisateur_id'] !== null
            && (int) $existingClient['utilisateur_id'] !== $userId
        ) {
            throw new RuntimeException('Le client de démonstration est déjà lié à un autre compte.');
        }

        if ($userId !== null && $existingClient['utilisateur_id'] === null) {
            $update = $database->prepare(
                'UPDATE clients SET utilisateur_id = :utilisateur_id WHERE id = :id'
            );
            $update->execute([
                'utilisateur_id' => $userId,
                'id' => $existingClient['id'],
            ]);
        }

        return (int) $existingClient['id'];
    }

    $statement = $database->prepare(
        'INSERT INTO clients (nom, telephone, email, adresse, utilisateur_id)
         VALUES (:nom, :telephone, :email, :adresse, :utilisateur_id)'
    );
    $statement->execute([
        'nom' => $name,
        'telephone' => $phone,
        'email' => $email,
        'adresse' => $address,
        'utilisateur_id' => $userId,
    ]);

    return (int) $database->lastInsertId();
}

function findOrCreateDemoProduct(
    PDO $database,
    int $categoryId,
    string $name,
    int $price,
    string $departure,
    int $seatCapacity
): int
{
    $statement = $database->prepare(
        'SELECT id FROM produits WHERE categorie_id = :categorie_id AND nom = :nom'
    );
    $statement->execute(['categorie_id' => $categoryId, 'nom' => $name]);
    $productId = $statement->fetchColumn();
    if ($productId !== false) {
        $update = $database->prepare(
            "UPDATE produits
             SET date_depart = :departure,
                 places_totales = MAX(places_totales, :seat_capacity)
             WHERE id = :id"
        );
        $update->execute([
            'departure' => $departure,
            'seat_capacity' => $seatCapacity,
            'id' => $productId,
        ]);
        return (int) $productId;
    }

    $statement = $database->prepare(
        'INSERT INTO produits
            (categorie_id, nom, description, prix, date_depart, places_totales)
         VALUES (:categorie_id, :nom, :description, :prix, :date_depart, :places_totales)'
    );
    $statement->execute([
        'categorie_id' => $categoryId,
        'nom' => $name,
        'description' => 'Service fictif destiné aux essais de l’application.',
        'prix' => $price,
        'date_depart' => $departure,
        'places_totales' => $seatCapacity,
    ]);

    return (int) $database->lastInsertId();
}

function ensureDemoOrder(
    PDO $database,
    int $clientId,
    int $productId,
    string $status,
    int $quantity,
    int $unitPrice,
    ?string $createdAt = null
): void {
    $statement = $database->prepare(
        'SELECT co.id
         FROM commandes co
         JOIN lignes_commande lc ON lc.commande_id = co.id
         WHERE co.client_id = :client_id
           AND co.statut = :statut
           AND lc.produit_id = :produit_id
           AND lc.quantite = :quantite
           AND lc.prix_unitaire = :prix_unitaire
         LIMIT 1'
    );
    $statement->execute([
        'client_id' => $clientId,
        'statut' => $status,
        'produit_id' => $productId,
        'quantite' => $quantity,
        'prix_unitaire' => $unitPrice,
    ]);
    if ($statement->fetchColumn() !== false) {
        return;
    }

    $createdAt ??= (new DateTimeImmutable())->format('Y-m-d H:i:s');
    $statement = $database->prepare(
        'INSERT INTO commandes (client_id, statut, date_commande)
         VALUES (:client_id, :statut, :date_commande)'
    );
    $statement->execute([
        'client_id' => $clientId,
        'statut' => $status,
        'date_commande' => $createdAt,
    ]);
    $orderId = (int) $database->lastInsertId();

    $statement = $database->prepare(
        'INSERT INTO lignes_commande (commande_id, produit_id, quantite, prix_unitaire)
         VALUES (:commande_id, :produit_id, :quantite, :prix_unitaire)'
    );
    $statement->execute([
        'commande_id' => $orderId,
        'produit_id' => $productId,
        'quantite' => $quantity,
        'prix_unitaire' => $unitPrice,
    ]);
    $lineId = (int) $database->lastInsertId();

    $occupiedStatement = $database->prepare(
        'SELECT numero_place FROM places_reservees
         WHERE produit_id = :produit_id AND active = 1'
    );
    $occupiedStatement->execute(['produit_id' => $productId]);
    $occupied = array_fill_keys(
        array_map('intval', $occupiedStatement->fetchAll(PDO::FETCH_COLUMN)),
        true
    );
    $seatInsert = $database->prepare(
        'INSERT INTO places_reservees
            (ligne_commande_id, produit_id, numero_place, active)
         VALUES (:line_id, :product_id, :seat_number, :active)'
    );
    $seatNumber = 1;
    for ($count = 0; $count < $quantity; $count++) {
        while (isset($occupied[$seatNumber])) {
            $seatNumber++;
        }
        $seatInsert->execute([
            'line_id' => $lineId,
            'product_id' => $productId,
            'seat_number' => $seatNumber,
            'active' => $status === 'annulee' ? 0 : 1,
        ]);
        $occupied[$seatNumber] = true;
        $seatNumber++;
    }
}

$newUsers = [];
$database->beginTransaction();

try {
    $admin = findOrCreateDemoUser(
        $database,
        'Administrateur Démo',
        'admin.demo@example.test',
        'administrateur'
    );
    $manager = findOrCreateDemoUser(
        $database,
        'Gestionnaire Démo',
        'gestionnaire.demo@example.test',
        'gestionnaire'
    );
    $user = findOrCreateDemoUser(
        $database,
        'Utilisateur Démo',
        'utilisateur.demo@example.test',
        'utilisateur'
    );
    $newUsers = [
        'Administrateur' => ['email' => 'admin.demo@example.test', ...$admin],
        'Gestionnaire' => ['email' => 'gestionnaire.demo@example.test', ...$manager],
        'Utilisateur' => ['email' => 'utilisateur.demo@example.test', ...$user],
    ];

    $categoryStatement = $database->prepare(
        'INSERT INTO categories (nom) VALUES (:nom)
         ON CONFLICT(nom) DO NOTHING'
    );
    $categoryStatement->execute(['nom' => 'Trajets de démonstration']);
    $categoryStatement = $database->prepare('SELECT id FROM categories WHERE nom = :nom');
    $categoryStatement->execute(['nom' => 'Trajets de démonstration']);
    $categoryId = (int) $categoryStatement->fetchColumn();

    $firstDeparture = (new DateTimeImmutable('+1 day'))->setTime(8, 0)->format('Y-m-d H:i:s');
    $secondDeparture = (new DateTimeImmutable('+2 days'))->setTime(10, 30)->format('Y-m-d H:i:s');
    $productOneId = findOrCreateDemoProduct(
        $database,
        $categoryId,
        'Antananarivo – Toamasina',
        35000,
        $firstDeparture,
        18
    );
    $productTwoId = findOrCreateDemoProduct(
        $database,
        $categoryId,
        'Antananarivo – Fianarantsoa',
        45000,
        $secondDeparture,
        18
    );

    $cities = ['Antananarivo', 'Toamasina', 'Fianarantsoa', 'Mahajanga', 'Antsirabe'];
    $demoClientIds = [];
    for ($number = 1; $number <= 250; $number++) {
        $suffix = sprintf('%02d', $number);
        $city = $cities[($number - 1) % count($cities)];
        $demoClientIds[] = findOrCreateDemoClient(
            $database,
            'Client Démo ' . $suffix,
            sprintf('034100%04d', $number),
            'client' . $suffix . '.demo@example.test',
            'Adresse de démonstration, ' . $city
        );
    }

    $linkedClientId = findOrCreateDemoClient(
        $database,
        'Utilisateur Démo',
        '0341999999',
        'utilisateur.demo@example.test',
        'Adresse de démonstration, Antananarivo',
        $user['id']
    );

    ensureDemoOrder($database, $demoClientIds[0], $productOneId, 'confirmee', 2, 35000);
    ensureDemoOrder($database, $demoClientIds[1], $productTwoId, 'en_attente', 1, 45000);
    ensureDemoOrder($database, $demoClientIds[2], $productOneId, 'annulee', 1, 35000);
    ensureDemoOrder($database, $linkedClientId, $productTwoId, 'confirmee', 1, 45000);

    $demoRoutes = [
        ['Antananarivo', 'Toamasina'],
        ['Antananarivo', 'Fianarantsoa'],
        ['Antananarivo', 'Mahajanga'],
        ['Antananarivo', 'Antsirabe'],
        ['Toamasina', 'Fianarantsoa'],
        ['Mahajanga', 'Antsirabe'],
    ];
    $reservationStatuses = [
        'en_attente',
        'confirmee',
        'annulee',
        'confirmee',
        'en_attente',
        'confirmee',
        'annulee',
        'confirmee',
    ];
    $today = new DateTimeImmutable('today');

    for ($tripNumber = 1; $tripNumber <= 60; $tripNumber++) {
        $dayOffset = intdiv($tripNumber - 1, 2) - 10;
        $departureDay = $today->modify(($dayOffset >= 0 ? '+' : '') . $dayOffset . ' days');
        $departureTime = $tripNumber % 2 === 0 ? '14:30' : '07:30';
        [$origin, $destination] = $demoRoutes[($tripNumber - 1) % count($demoRoutes)];
        $routeName = 'Voyage de test ' . sprintf('%03d', $tripNumber)
            . ' - ' . $origin . ' - ' . $destination;
        $price = 25000 + ($tripNumber % 8) * 2500;
        $departure = $departureDay->format('Y-m-d') . ' ' . $departureTime . ':00';
        $tripId = findOrCreateDemoProduct(
            $database,
            $categoryId,
            $routeName,
            $price,
            $departure,
            24
        );

        foreach ($reservationStatuses as $reservationNumber => $status) {
            $clientIndex = ($tripNumber * 7 + $reservationNumber * 13) % count($demoClientIds);
            $quantity = 1 + (($tripNumber + $reservationNumber) % 3);
            $createdAt = $departureDay
                ->modify('-' . (1 + (($tripNumber + $reservationNumber) % 20)) . ' days')
                ->setTime(8 + ($reservationNumber % 10), 15)
                ->format('Y-m-d H:i:s');

            ensureDemoOrder(
                $database,
                $demoClientIds[$clientIndex],
                $tripId,
                $status,
                $quantity,
                $price,
                $createdAt
            );
        }
    }

    $database->commit();
} catch (Throwable $exception) {
    if ($database->inTransaction()) {
        $database->rollBack();
    }
    throw $exception;
}

echo "Comptes de démonstration (mots de passe générés uniquement pour les nouveaux comptes) :\n";
foreach ($newUsers as $role => $account) {
    if ($account['password'] === null) {
        echo '- ' . $role . ' : ' . $account['email'] . ' (déjà présent, mot de passe inchangé)' . PHP_EOL;
        continue;
    }

    echo '- ' . $role . ' : ' . $account['email'] . ' / ' . $account['password'] . PHP_EOL;
}
$counts = [];
foreach (['clients', 'produits', 'commandes', 'lignes_commande', 'places_reservees'] as $table) {
    $counts[] = $table . ' ' . (int) $database->query('SELECT COUNT(*) FROM ' . $table)->fetchColumn();
}
echo "Jeu de test prêt : 250 clients fictifs, 60 voyages et 480 réservations générés (plus les données initiales). ";
echo implode(', ', $counts) . ".\n";
echo "Ces comptes sont réservés au développement local ; ne les utilisez pas en production.\n";
