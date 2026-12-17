<?php

function migratePasswordResetTable(PDO $database): void
{
    $tableExists = $database->query(
        "SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'password_resets'"
    )->fetchColumn();
    if (!$tableExists) {
        return;
    }

    $columns = array_column(
        $database->query('PRAGMA table_info(password_resets)')->fetchAll(PDO::FETCH_ASSOC),
        'name'
    );
    $requiredColumns = [
        'utilisateur_id', 'email', 'token_hash', 'email_id', 'date_creation',
        'date_expiration', 'date_utilisation', 'requested_ip',
    ];
    if (array_diff($requiredColumns, $columns) === []) {
        return;
    }

    $columnExpression = static function (array $available, array $names, string $fallback): string {
        foreach ($names as $name) {
            if (in_array($name, $available, true)) {
                return $name;
            }
        }

        return $fallback;
    };
    $hasId = in_array('id', $columns, true);
    $id = $hasId ? 'id' : 'rowid';
    $userId = $columnExpression($columns, ['utilisateur_id'], 'NULL');
    if (!in_array('utilisateur_id', $columns, true) && in_array('email', $columns, true)) {
        $userId = '(SELECT id FROM utilisateurs WHERE email = password_resets_legacy.email COLLATE NOCASE LIMIT 1)';
    }
    $email = $columnExpression($columns, ['email'], "(SELECT email FROM utilisateurs WHERE id = password_resets_legacy.utilisateur_id LIMIT 1)");
    $tokenHash = $columnExpression($columns, ['token_hash'], 'NULL');
    $emailId = $columnExpression($columns, ['email_id'], 'NULL');
    $createdAt = $columnExpression($columns, ['date_creation', 'created_at'], 'CURRENT_TIMESTAMP');
    $expiresAt = $columnExpression($columns, ['date_expiration', 'expires_at'], 'NULL');
    $usedAt = $columnExpression($columns, ['date_utilisation', 'used_at'], 'NULL');
    $requestedIp = $columnExpression($columns, ['requested_ip'], 'NULL');

    $database->exec('PRAGMA foreign_keys = OFF');
    try {
        $database->beginTransaction();
        $database->exec('DROP TABLE IF EXISTS password_resets_migration');
        $database->exec(
            'CREATE TABLE password_resets_migration (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                utilisateur_id INTEGER,
                email TEXT NOT NULL COLLATE NOCASE,
                token_hash TEXT UNIQUE,
                email_id INTEGER,
                date_creation TEXT NOT NULL,
                date_expiration TEXT,
                date_utilisation TEXT,
                requested_ip TEXT,
                FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL,
                FOREIGN KEY (email_id) REFERENCES emails(id) ON DELETE SET NULL
            )'
        );
        $database->exec(
            "INSERT INTO password_resets_migration
                (id, utilisateur_id, email, token_hash, email_id, date_creation,
                 date_expiration, date_utilisation, requested_ip)
             SELECT $id, $userId, COALESCE($email, ''), $tokenHash, $emailId,
                    COALESCE($createdAt, CURRENT_TIMESTAMP), $expiresAt, $usedAt, $requestedIp
             FROM password_resets AS password_resets_legacy"
        );
        $database->exec('DROP TABLE password_resets');
        $database->exec('ALTER TABLE password_resets_migration RENAME TO password_resets');
        $database->commit();
    } catch (Throwable $exception) {
        if ($database->inTransaction()) {
            $database->rollBack();
        }
        throw $exception;
    } finally {
        $database->exec('PRAGMA foreign_keys = ON');
    }
}

function migrateDatabase(PDO $database, string $schemaPath): void
{
    $productTableExists = $database->query(
        "SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'produits'"
    )->fetchColumn();
    if ($productTableExists) {
        $zeroPriceCount = (int) $database->query(
            'SELECT COUNT(*) FROM produits WHERE prix <= 0'
        )->fetchColumn();
        if ($zeroPriceCount > 0) {
            throw new RuntimeException(
                'La migration est arrêtée : corrigez manuellement les départs dont le tarif est nul ou négatif avant de continuer.'
            );
        }
    }

    $clientsTableExists = $database->query(
        "SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'clients'"
    )->fetchColumn();
    if ($clientsTableExists) {
        $clientColumns = $database->query('PRAGMA table_info(clients)')->fetchAll(PDO::FETCH_ASSOC);
        $hasUserLink = false;
        foreach ($clientColumns as $column) {
            if ($column['name'] === 'utilisateur_id') {
                $hasUserLink = true;
                break;
            }
        }
        if (!$hasUserLink) {
            $database->exec(
                'ALTER TABLE clients
                 ADD COLUMN utilisateur_id INTEGER
                 REFERENCES utilisateurs(id) ON DELETE RESTRICT'
            );
        }
    }

    migratePasswordResetTable($database);

    // Remplace l'ancien index global par un index de déduplication par destinataire.
    $database->exec('DROP INDEX IF EXISTS idx_emails_retard_commande_unique');

    $ordersTableExists = $database->query(
        "SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'commandes'"
    )->fetchColumn();
    if ($ordersTableExists) {
        $orderColumns = $database->query('PRAGMA table_info(commandes)')->fetchAll(PDO::FETCH_ASSOC);
        if (!in_array('idempotency_token', array_column($orderColumns, 'name'), true)) {
            $database->exec('ALTER TABLE commandes ADD COLUMN idempotency_token TEXT');
        }
    }

    $schema = file_get_contents($schemaPath);
    if ($schema === false) {
        throw new RuntimeException('Impossible de lire le schéma de la base de données.');
    }
    $database->exec($schema);

    foreach ([
        'clients' => 'deleted_at',
        'produits' => 'deleted_at',
    ] as $table => $columnName) {
        $columns = $database->query('PRAGMA table_info(' . $table . ')')->fetchAll(PDO::FETCH_ASSOC);
        if (!in_array($columnName, array_column($columns, 'name'), true)) {
            $database->exec('ALTER TABLE ' . $table . ' ADD COLUMN ' . $columnName . ' TEXT');
        }
    }

    $orderColumns = $database->query('PRAGMA table_info(commandes)')->fetchAll(PDO::FETCH_ASSOC);
    $existingOrderColumns = array_column($orderColumns, 'name');
    if (!in_array('date_limite_paiement', $existingOrderColumns, true)) {
        // Les échéances historiques restent NULL : leurs dates et fuseaux ne sont pas toujours fiables.
        $database->exec('ALTER TABLE commandes ADD COLUMN date_limite_paiement TEXT');
    }

    $productColumns = $database->query('PRAGMA table_info(produits)')->fetchAll(PDO::FETCH_ASSOC);
    $existingProductColumns = array_column($productColumns, 'name');
    if (!in_array('date_depart', $existingProductColumns, true)) {
        $database->exec("ALTER TABLE produits ADD COLUMN date_depart TEXT NOT NULL DEFAULT ''");
    }
    if (!in_array('places_totales', $existingProductColumns, true)) {
        $database->exec(
            'ALTER TABLE produits
             ADD COLUMN places_totales INTEGER NOT NULL DEFAULT 0 CHECK (places_totales >= 0)'
        );
    }

    $clientColumns = $database->query('PRAGMA table_info(clients)')->fetchAll(PDO::FETCH_ASSOC);
    $telephoneIsRequired = false;
    foreach ($clientColumns as $column) {
        if ($column['name'] === 'telephone' && (int) $column['notnull'] === 1) {
            $telephoneIsRequired = true;
            break;
        }
    }

    $userDeleteAction = '';
    $clientForeignKeys = $database->query('PRAGMA foreign_key_list(clients)')->fetchAll(PDO::FETCH_ASSOC);
    foreach ($clientForeignKeys as $foreignKey) {
        if ($foreignKey['from'] === 'utilisateur_id' && $foreignKey['table'] === 'utilisateurs') {
            $userDeleteAction = strtoupper($foreignKey['on_delete']);
            break;
        }
    }

    if ($telephoneIsRequired || $userDeleteAction !== 'RESTRICT') {
        $database->exec('PRAGMA foreign_keys = OFF');

        try {
            $database->beginTransaction();
            $database->exec('DROP TRIGGER IF EXISTS trg_utilisateur_cree_fiche_client');
            $database->exec('DROP TRIGGER IF EXISTS trg_utilisateur_redevient_client');
            $database->exec(
                'CREATE TABLE clients_migration (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    nom TEXT NOT NULL,
                    telephone TEXT,
                    email TEXT,
                    adresse TEXT,
                    utilisateur_id INTEGER,
                    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    deleted_at TEXT,
                    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE RESTRICT
                )'
            );
            $database->exec(
                'INSERT INTO clients_migration
                    (id, nom, telephone, email, adresse, utilisateur_id, date_creation, deleted_at)
                 SELECT id, nom, telephone, email, adresse, utilisateur_id, date_creation, deleted_at
                 FROM clients'
            );
            $database->exec('DROP TABLE clients');
            $database->exec('ALTER TABLE clients_migration RENAME TO clients');
            $database->exec('CREATE INDEX idx_clients_nom ON clients(nom COLLATE NOCASE)');
            $database->exec('CREATE UNIQUE INDEX idx_clients_utilisateur ON clients(utilisateur_id)');
            $database->exec('CREATE INDEX idx_clients_email ON clients(email COLLATE NOCASE)');
            $database->commit();
        } catch (Throwable $exception) {
            if ($database->inTransaction()) {
                $database->rollBack();
            }
            throw $exception;
        } finally {
            $database->exec('PRAGMA foreign_keys = ON');
        }
    }

    $orderColumns = $database->query('PRAGMA table_info(commandes)')->fetchAll(PDO::FETCH_ASSOC);
    $clientColumnIsRequired = false;
    foreach ($orderColumns as $column) {
        if ($column['name'] === 'client_id' && (int) $column['notnull'] === 1) {
            $clientColumnIsRequired = true;
            break;
        }
    }

    $clientDeleteAction = '';
    $orderForeignKeys = $database->query('PRAGMA foreign_key_list(commandes)')->fetchAll(PDO::FETCH_ASSOC);
    foreach ($orderForeignKeys as $foreignKey) {
        if ($foreignKey['from'] === 'client_id' && $foreignKey['table'] === 'clients') {
            $clientDeleteAction = strtoupper($foreignKey['on_delete']);
            break;
        }
    }

    if ($clientColumnIsRequired || $clientDeleteAction !== 'SET NULL') {
        $database->exec('PRAGMA foreign_keys = OFF');

        try {
            $database->beginTransaction();
            $database->exec(
                "CREATE TABLE commandes_migration (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    client_id INTEGER,
                    date_commande TEXT NOT NULL,
                    date_limite_paiement TEXT,
                    statut TEXT NOT NULL DEFAULT 'confirmee'
                        CHECK (statut IN ('en_attente', 'confirmee', 'annulee')),
                    idempotency_token TEXT,
                    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE SET NULL
                )"
            );
            $database->exec(
                'INSERT INTO commandes_migration
                    (id, client_id, date_commande, date_limite_paiement, statut, idempotency_token)
                 SELECT id, client_id, date_commande, date_limite_paiement, statut, idempotency_token
                 FROM commandes'
            );
            $database->exec('DROP TRIGGER IF EXISTS trg_paiement_commande_non_annulee');
            $database->exec('DROP TABLE commandes');
            $database->exec('ALTER TABLE commandes_migration RENAME TO commandes');
            $database->exec(
                'CREATE INDEX IF NOT EXISTS idx_commandes_client_date
                 ON commandes(client_id, date_commande DESC)'
            );
            $database->commit();
        } catch (Throwable $exception) {
            if ($database->inTransaction()) {
                $database->rollBack();
            }
            throw $exception;
        } finally {
            $database->exec('PRAGMA foreign_keys = ON');
        }
    }

    $database->exec($schema);

    $database->beginTransaction();
    try {
        $database->exec(
            "UPDATE produits
             SET places_totales = (
                 SELECT COALESCE(SUM(CASE WHEN lc.quantite > 0 THEN lc.quantite ELSE 0 END), 0)
                 FROM lignes_commande lc
                 JOIN commandes co ON co.id = lc.commande_id
                 WHERE lc.produit_id = produits.id
                   AND co.statut IN ('en_attente', 'confirmee')
             )
             WHERE places_totales < (
                 SELECT COALESCE(SUM(CASE WHEN lc.quantite > 0 THEN lc.quantite ELSE 0 END), 0)
                 FROM lignes_commande lc
                 JOIN commandes co ON co.id = lc.commande_id
                 WHERE lc.produit_id = produits.id
                   AND co.statut IN ('en_attente', 'confirmee')
             )"
        );
        $unassignedLines = $database->query(
            "SELECT lc.id, lc.produit_id,
                    CASE WHEN lc.quantite > 0 THEN lc.quantite ELSE 0 END AS reservation_count,
                    COUNT(pr.id) AS assigned_count
             FROM lignes_commande lc
             JOIN commandes co ON co.id = lc.commande_id
             LEFT JOIN places_reservees pr
               ON pr.ligne_commande_id = lc.id AND pr.active = 1
             WHERE co.statut IN ('en_attente', 'confirmee')
             GROUP BY lc.id
             HAVING reservation_count > COUNT(pr.id)
             ORDER BY co.id, lc.id"
        )->fetchAll(PDO::FETCH_ASSOC);
        $occupiedSeats = [];
        foreach ($database->query(
            'SELECT produit_id, numero_place FROM places_reservees WHERE active = 1'
        )->fetchAll(PDO::FETCH_ASSOC) as $seat) {
            $occupiedSeats[(int) $seat['produit_id']][(int) $seat['numero_place']] = true;
        }
        $insertSeat = $database->prepare(
            'INSERT INTO places_reservees
                (ligne_commande_id, produit_id, numero_place, active)
             VALUES (:line_id, :product_id, :seat_number, 1)'
        );
        foreach ($unassignedLines as $line) {
            $productId = (int) $line['produit_id'];
            $seatNumber = 1;
            $missingSeatCount = (int) $line['reservation_count'] - (int) $line['assigned_count'];
            for ($count = 0; $count < $missingSeatCount; $count++) {
                while (isset($occupiedSeats[$productId][$seatNumber])) {
                    $seatNumber++;
                }
                $insertSeat->execute([
                    'line_id' => (int) $line['id'],
                    'product_id' => $productId,
                    'seat_number' => $seatNumber,
                ]);
                $occupiedSeats[$productId][$seatNumber] = true;
                $seatNumber++;
            }
        }

        $database->commit();
    } catch (Throwable $exception) {
        if ($database->inTransaction()) {
            $database->rollBack();
        }
        throw $exception;
    }

    $foreignKeyViolation = $database->query('PRAGMA foreign_key_check')->fetch(PDO::FETCH_ASSOC);
    if ($foreignKeyViolation !== false) {
        throw new RuntimeException('La migration a révélé une référence invalide dans la base.');
    }

    $database->exec(
        "INSERT INTO clients (nom, email, utilisateur_id)
         SELECT u.nom, u.email, u.id
         FROM utilisateurs u
         WHERE u.role = 'utilisateur'
           AND NOT EXISTS (
               SELECT 1 FROM clients c WHERE c.utilisateur_id = u.id
           )"
    );
}
