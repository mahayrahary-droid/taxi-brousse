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

function findOrCreateDemoProduct(PDO $database, int $categoryId, string $name, int $price): int
{
    $statement = $database->prepare(
        'SELECT id FROM produits WHERE categorie_id = :categorie_id AND nom = :nom'
    );
    $statement->execute(['categorie_id' => $categoryId, 'nom' => $name]);
    $productId = $statement->fetchColumn();
    if ($productId !== false) {
        return (int) $productId;
    }

    $statement = $database->prepare(
        'INSERT INTO produits (categorie_id, nom, description, prix)
         VALUES (:categorie_id, :nom, :description, :prix)'
    );
    $statement->execute([
        'categorie_id' => $categoryId,
        'nom' => $name,
        'description' => 'Service fictif destiné aux essais de l’application.',
        'prix' => $price,
    ]);

    return (int) $database->lastInsertId();
}

function ensureDemoOrder(
    PDO $database,
    int $clientId,
    int $productId,
    string $status,
    int $quantity,
    int $unitPrice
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

    $statement = $database->prepare(
        'INSERT INTO commandes (client_id, statut) VALUES (:client_id, :statut)'
    );
    $statement->execute(['client_id' => $clientId, 'statut' => $status]);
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

    $productOneId = findOrCreateDemoProduct(
        $database,
        $categoryId,
        'Antananarivo – Toamasina',
        35000
    );
    $productTwoId = findOrCreateDemoProduct(
        $database,
        $categoryId,
        'Antananarivo – Fianarantsoa',
        45000
    );

    $cities = ['Antananarivo', 'Toamasina', 'Fianarantsoa', 'Mahajanga', 'Antsirabe'];
    $demoClientIds = [];
    for ($number = 1; $number <= 25; $number++) {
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
echo "Données prêtes : 25 clients de démonstration, 1 fiche liée au compte utilisateur, 2 services et 4 commandes.\n";
echo "Ces comptes sont réservés au développement local ; ne les utilisez pas en production.\n";
