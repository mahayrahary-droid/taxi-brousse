<?php

class Commande
{
    private const PAGE_SIZE = 20;

    public static function statuses(): array
    {
        return [
            'en_attente' => 'En attente',
            'confirmee' => 'Confirmée',
            'annulee' => 'Annulée',
        ];
    }

    public static function paginate(
        PDO $database,
        string $search,
        string $status,
        string $fromDate,
        string $toDate,
        string $sort,
        string $direction,
        int $requestedPage,
        ?int $clientId = null,
        string $paymentFilter = ''
    ): array {
        $conditions = [];
        $parameters = [];

        if ($clientId !== null) {
            $conditions[] = 'co.client_id = :client_id';
            $parameters['client_id'] = $clientId;
        }
        if ($paymentFilter === 'payee') {
            $conditions[] = 'pa.id IS NOT NULL';
        } elseif ($paymentFilter === 'impayee') {
            $conditions[] = 'pa.id IS NULL';
        } elseif ($paymentFilter === 'en_retard') {
            $conditions[] = "pa.id IS NULL AND co.statut <> 'annulee'
                AND co.date_limite_paiement IS NOT NULL AND co.date_limite_paiement < :now";
            $parameters['now'] = DateMetier::nowForDatabase();
        }
        if ($status !== '') {
            $conditions[] = 'co.statut = :statut';
            $parameters['statut'] = $status;
        }
        if ($fromDate !== '') {
            $conditions[] = "date(co.date_commande) >= date(:date_from)";
            $parameters['date_from'] = $fromDate;
        }
        if ($toDate !== '') {
            $conditions[] = "date(co.date_commande) <= date(:date_to)";
            $parameters['date_to'] = $toDate;
        }
        if ($search !== '') {
            $escapedSearch = strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']);
            $pattern = '%' . $escapedSearch . '%';
            $conditions[] = "(
                CAST(co.id AS TEXT) LIKE :order_id ESCAPE '!'
                OR c.nom LIKE :client_name ESCAPE '!'
                OR c.email LIKE :client_email ESCAPE '!'
                OR EXISTS (
                    SELECT 1
                    FROM lignes_commande search_line
                    JOIN produits search_product ON search_product.id = search_line.produit_id
                    WHERE search_line.commande_id = co.id
                      AND search_product.nom LIKE :product_name ESCAPE '!'
                )
            )";
            $parameters['order_id'] = $pattern;
            $parameters['client_name'] = $pattern;
            $parameters['client_email'] = $pattern;
            $parameters['product_name'] = $pattern;
        }

        $whereClause = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
        $count = $database->prepare(
            'SELECT COUNT(*) FROM commandes co
             LEFT JOIN clients c ON c.id = co.client_id
             LEFT JOIN paiements pa ON pa.commande_id = co.id' . $whereClause
        );
        $count->execute($parameters);
        $total = (int) $count->fetchColumn();
        $totalPages = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = min(max(1, $requestedPage), $totalPages);
        $offset = ($page - 1) * self::PAGE_SIZE;

        $sortColumns = [
            'date_commande' => 'co.date_commande',
            'client' => 'c.nom COLLATE NOCASE',
            'statut' => 'co.statut',
            'total' => 'total',
        ];
        $sortColumn = $sortColumns[$sort] ?? $sortColumns['date_commande'];
        $sortDirection = $direction === 'asc' ? 'ASC' : 'DESC';

        $statement = $database->prepare(
            'SELECT co.id, co.client_id, co.date_commande, co.date_limite_paiement, co.statut,
                    c.nom AS client_nom,
                    pa.id AS paiement_id, pa.date_paiement,
                    COUNT(lc.id) AS nombre_lignes,
                    COALESCE(SUM(lc.quantite * lc.prix_unitaire), 0) AS total
             FROM commandes co
             LEFT JOIN clients c ON c.id = co.client_id
             LEFT JOIN paiements pa ON pa.commande_id = co.id
             LEFT JOIN lignes_commande lc ON lc.commande_id = co.id'
            . $whereClause .
            ' GROUP BY co.id
              ORDER BY ' . $sortColumn . ' ' . $sortDirection . ', co.id DESC
              LIMIT :limit OFFSET :offset'
        );
        foreach ($parameters as $name => $value) {
            $statement->bindValue(':' . $name, $value, PDO::PARAM_STR);
        }
        $statement->bindValue(':limit', self::PAGE_SIZE, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return [
            'orders' => $statement->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
            'page' => $page,
            'totalPages' => $totalPages,
        ];
    }

    public static function findById(PDO $database, int $id): ?array
    {
        $statement = $database->prepare(
            'SELECT co.id, co.client_id, co.date_commande, co.date_limite_paiement, co.statut,
                    c.nom AS client_nom, c.email AS client_email,
                    pa.id AS paiement_id, pa.date_paiement,
                    COALESCE(SUM(lc.quantite * lc.prix_unitaire), 0) AS total
             FROM commandes co
             LEFT JOIN clients c ON c.id = co.client_id
             LEFT JOIN paiements pa ON pa.commande_id = co.id
             LEFT JOIN lignes_commande lc ON lc.commande_id = co.id
             WHERE co.id = :id
             GROUP BY co.id'
        );
        $statement->execute(['id' => $id]);
        $order = $statement->fetch(PDO::FETCH_ASSOC);

        return $order ?: null;
    }

    public static function lines(PDO $database, int $orderId): array
    {
        $statement = $database->prepare(
            'SELECT lc.id, lc.produit_id, lc.quantite, lc.prix_unitaire,
                    p.nom AS produit_nom, p.actif AS produit_actif,
                    GROUP_CONCAT(pr.numero_place, \',\') AS places
             FROM lignes_commande lc
             JOIN produits p ON p.id = lc.produit_id
             LEFT JOIN places_reservees pr ON pr.ligne_commande_id = lc.id
             WHERE lc.commande_id = :commande_id
             GROUP BY lc.id
             ORDER BY p.nom COLLATE NOCASE, lc.id'
        );
        $statement->execute(['commande_id' => $orderId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function statusHistory(PDO $database, int $orderId): array
    {
        return AuditLog::forEntity(
            $database,
            'commande',
            $orderId,
            'reservation.status_changed'
        );
    }

    public static function findByIdempotencyToken(PDO $database, string $token): ?array
    {
        if (preg_match('/^[a-f0-9]{32}$/', $token) !== 1) {
            return null;
        }

        $statement = $database->prepare(
            'SELECT id, client_id FROM commandes WHERE idempotency_token = :token'
        );
        $statement->execute(['token' => $token]);
        $order = $statement->fetch(PDO::FETCH_ASSOC);

        return $order ?: null;
    }

    public static function createWithLines(
        PDO $database,
        int $clientId,
        array $lines,
        ?int $actorUserId = null,
        ?string $idempotencyToken = null
    ): int {
        $database->exec('PRAGMA busy_timeout = 5000');
        $database->exec('BEGIN IMMEDIATE TRANSACTION');
        $transactionStarted = true;

        try {
            $clientStatement = $database->prepare(
                'SELECT 1 FROM clients WHERE id = :id AND deleted_at IS NULL'
            );
            $clientStatement->execute(['id' => $clientId]);
            if ($clientStatement->fetchColumn() === false) {
                throw new InvalidArgumentException('Le client choisi n’est plus disponible.');
            }

            self::lockProducts($database, $lines);
            self::rejectDuplicateProducts($lines);
            $productPrices = self::activeProductPrices($database, $lines);
            if (count($productPrices) !== count($lines)) {
                throw new InvalidArgumentException(
                    'Un ou plusieurs produits ne sont plus disponibles.'
                );
            }

            $statement = $database->prepare(
                'INSERT INTO commandes
                    (client_id, date_commande, date_limite_paiement, statut, idempotency_token)
                 VALUES
                    (:client_id, :date_commande, :date_limite_paiement, :statut, :idempotency_token)'
            );
            $createdAt = DateMetier::now();
            $departures = array_map(
                static fn (array $product): string => $product['date_depart'],
                array_values($productPrices)
            );
            $statement->execute([
                'client_id' => $clientId,
                'date_commande' => $createdAt->format('Y-m-d H:i:s'),
                'date_limite_paiement' => DateMetier::paymentDeadline($departures, $createdAt),
                'statut' => 'confirmee',
                'idempotency_token' => $idempotencyToken,
            ]);
            $orderId = (int) $database->lastInsertId();

            $lineStatement = $database->prepare(
                'INSERT INTO lignes_commande
                    (commande_id, produit_id, quantite, prix_unitaire)
                 VALUES (:commande_id, :produit_id, :quantite, :prix_unitaire)'
            );
            foreach ($lines as $line) {
                self::validateSeats($database, $line, null);
            }

            foreach ($lines as $line) {
                $lineStatement->execute([
                    'commande_id' => $orderId,
                    'produit_id' => $line['produit_id'],
                    'quantite' => $line['quantite'],
                    'prix_unitaire' => $productPrices[$line['produit_id']]['prix'],
                ]);
                $lineId = (int) $database->lastInsertId();
                self::insertSeats($database, $lineId, (int) $line['produit_id'], $line['places']);
            }

            AuditLog::record(
                $database,
                $actorUserId,
                'reservation.created',
                'commande',
                $orderId,
                [
                    'line_count' => count($lines),
                    'seat_count' => array_sum(array_column($lines, 'quantite')),
                ]
            );
            $database->exec('COMMIT');
            $transactionStarted = false;
            return $orderId;
        } catch (Throwable $exception) {
            if ($transactionStarted) {
                $database->exec('ROLLBACK');
            }
            throw $exception;
        }
    }

    public static function updatePendingLines(
        PDO $database,
        int $orderId,
        array $lines,
        ?int $actorUserId = null
    ): void {
        $database->beginTransaction();

        try {
            self::lockProducts($database, $lines);
            self::rejectDuplicateProducts($lines);
            $statusStatement = $database->prepare(
                'SELECT statut,
                        EXISTS (SELECT 1 FROM paiements WHERE commande_id = commandes.id) AS est_payee
                 FROM commandes WHERE id = :id'
            );
            $statusStatement->execute(['id' => $orderId]);
            $orderState = $statusStatement->fetch(PDO::FETCH_ASSOC);
            if (!$orderState || $orderState['statut'] !== 'en_attente' || (int) $orderState['est_payee'] === 1) {
                throw new DomainException('Seule une commande en attente et impayée peut être modifiée.');
            }

            $oldLinesStatement = $database->prepare(
                'SELECT produit_id, prix_unitaire
                 FROM lignes_commande WHERE commande_id = :commande_id'
            );
            $oldLinesStatement->execute(['commande_id' => $orderId]);
            $oldPrices = [];
            foreach ($oldLinesStatement->fetchAll(PDO::FETCH_ASSOC) as $oldLine) {
                $oldPrices[(int) $oldLine['produit_id']] = (int) $oldLine['prix_unitaire'];
            }

            $currentPrices = self::activeProductPrices($database, $lines);
            foreach ($lines as $line) {
                $productId = $line['produit_id'];
                if (!array_key_exists($productId, $oldPrices) && !array_key_exists($productId, $currentPrices)) {
                    throw new InvalidArgumentException(
                        'Un ou plusieurs produits ne sont plus disponibles.'
                    );
                }
                self::validateSeats($database, $line, $orderId);
            }

            $deleteStatement = $database->prepare(
                'DELETE FROM lignes_commande WHERE commande_id = :commande_id'
            );
            $deleteStatement->execute(['commande_id' => $orderId]);
            $insertStatement = $database->prepare(
                'INSERT INTO lignes_commande
                    (commande_id, produit_id, quantite, prix_unitaire)
                 VALUES (:commande_id, :produit_id, :quantite, :prix_unitaire)'
            );

            foreach ($lines as $line) {
                $productId = $line['produit_id'];
                $price = $oldPrices[$productId] ?? $currentPrices[$productId]['prix'];
                $insertStatement->execute([
                    'commande_id' => $orderId,
                    'produit_id' => $productId,
                    'quantite' => $line['quantite'],
                    'prix_unitaire' => $price,
                ]);
                $lineId = (int) $database->lastInsertId();
                self::insertSeats($database, $lineId, (int) $productId, $line['places']);
            }

            AuditLog::record(
                $database,
                $actorUserId,
                'reservation.updated',
                'commande',
                $orderId,
                [
                    'line_count' => count($lines),
                    'seat_count' => array_sum(array_column($lines, 'quantite')),
                ]
            );
            $database->commit();
        } catch (Throwable $exception) {
            if ($database->inTransaction()) {
                $database->rollBack();
            }
            throw $exception;
        }
    }

    public static function changeStatus(
        PDO $database,
        int $id,
        string $newStatus,
        string $actorRole,
        ?int $actorUserId = null
    ): bool {
        if (
            !in_array($newStatus, ['confirmee', 'annulee'], true)
            || !in_array($actorRole, ['administrateur', 'gestionnaire'], true)
            || $newStatus === 'annulee' && $actorRole !== 'gestionnaire'
        ) {
            return false;
        }

        $database->beginTransaction();
        try {
            $currentStatus = $database->prepare('SELECT statut FROM commandes WHERE id = :id');
            $currentStatus->execute(['id' => $id]);
            $previousStatus = $currentStatus->fetchColumn();
            if ($previousStatus === false) {
                $database->rollBack();
                return false;
            }

            $statement = $database->prepare(
                "UPDATE commandes
                 SET statut = :new_status
                 WHERE id = :id
                   AND (
                       (statut = 'en_attente' AND :pending_status IN ('confirmee', 'annulee'))
                       OR (statut = 'confirmee' AND :confirmed_status = 'annulee')
                   )
                   AND (:new_status <> 'annulee' OR NOT EXISTS (
                       SELECT 1 FROM paiements WHERE commande_id = commandes.id
                   ))"
            );
            $statement->execute([
                'new_status' => $newStatus,
                'id' => $id,
                'pending_status' => $newStatus,
                'confirmed_status' => $newStatus,
            ]);
            if ($statement->rowCount() !== 1) {
                $database->rollBack();
                return false;
            }

            if ($newStatus === 'annulee') {
                $releaseSeats = $database->prepare(
                    'UPDATE places_reservees
                     SET active = 0
                     WHERE ligne_commande_id IN (
                         SELECT id FROM lignes_commande WHERE commande_id = :commande_id
                     )'
                );
                $releaseSeats->execute(['commande_id' => $id]);
            }

            AuditLog::record(
                $database,
                $actorUserId,
                'reservation.status_changed',
                'commande',
                $id,
                ['from' => $previousStatus, 'to' => $newStatus]
            );
            $database->commit();
            return true;
        } catch (Throwable $exception) {
            if ($database->inTransaction()) {
                $database->rollBack();
            }
            throw $exception;
        }
    }

    private static function activeProductPrices(PDO $database, array $lines): array
    {
        $productIds = array_values(array_unique(array_column($lines, 'produit_id')));
        if (!$productIds) {
            return [];
        }

        $placeholders = [];
        $parameters = ['now' => DateMetier::nowForDatabase()];
        foreach ($productIds as $index => $productId) {
            $placeholder = ':product_' . $index;
            $placeholders[] = $placeholder;
            $parameters['product_' . $index] = (int) $productId;
        }
        $statement = $database->prepare(
            "SELECT id, prix, date_depart FROM produits
             WHERE deleted_at IS NULL AND actif = 1 AND prix > 0
               AND date_depart <> '' AND date_depart >= :now
               AND strftime('%Y-%m-%d %H:%M:%S', date_depart) = date_depart
               AND id IN (" . implode(', ', $placeholders) . ')'
        );
        $statement->execute($parameters);

        $prices = [];
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $product) {
            $prices[(int) $product['id']] = [
                'prix' => (int) $product['prix'],
                'date_depart' => $product['date_depart'],
            ];
        }

        return $prices;
    }

    private static function lockProducts(PDO $database, array $lines): void
    {
        $productIds = array_values(array_unique(array_column($lines, 'produit_id')));
        if (!$productIds) {
            return;
        }

        $placeholders = implode(', ', array_fill(0, count($productIds), '?'));
        $statement = $database->prepare(
            'UPDATE produits SET actif = actif WHERE id IN (' . $placeholders . ')'
        );
        $statement->execute($productIds);
    }

    private static function rejectDuplicateProducts(array $lines): void
    {
        $productIds = [];
        foreach ($lines as $line) {
            $productId = (int) $line['produit_id'];
            if (isset($productIds[$productId])) {
                throw new InvalidArgumentException(
                    'Un même départ ne peut apparaître qu’une fois dans une réservation.'
                );
            }
            $productIds[$productId] = true;
        }
    }

    private static function validateSeats(PDO $database, array $line, ?int $orderId): void
    {
        $seats = $line['places'] ?? [];
        if (!is_array($seats) || count($seats) !== (int) $line['quantite'] || !$seats) {
            throw new InvalidArgumentException('Le nombre de sièges doit correspondre à la quantité.');
        }

        $selectedSeats = [];
        foreach ($seats as $seat) {
            if (!is_int($seat) || $seat < 1 || isset($selectedSeats[$seat])) {
                throw new InvalidArgumentException('La sélection des sièges est invalide.');
            }
            $selectedSeats[$seat] = true;
        }

        $productStatement = $database->prepare(
            "SELECT id, places_totales, actif, prix, date_depart
             FROM produits WHERE id = :id AND deleted_at IS NULL"
        );
        $productStatement->execute(['id' => $line['produit_id']]);
        $product = $productStatement->fetch(PDO::FETCH_ASSOC);
        if (!$product) {
            throw new InvalidArgumentException('Le voyage sélectionné n’existe plus.');
        }
        $departure = DateMetier::parse($product['date_depart']);
        if (
            !(int) $product['actif']
            || (int) $product['prix'] <= 0
            || $departure === null
            || $departure < DateMetier::now()
        ) {
            throw new DomainException('Ce départ n’est plus ouvert aux réservations.');
        }

        $availableSeats = Produit::availableSeatMap($database, [$product], $orderId)[(int) $product['id']];
        $availableSet = array_fill_keys($availableSeats, true);
        foreach (array_keys($selectedSeats) as $seatNumber) {
            if (!isset($availableSet[$seatNumber])) {
                throw new DomainException('Une ou plusieurs places ne sont plus disponibles.');
            }
        }
    }

    private static function insertSeats(PDO $database, int $lineId, int $productId, array $seats): void
    {
        $statement = $database->prepare(
            'INSERT INTO places_reservees
                (ligne_commande_id, produit_id, numero_place, active)
             VALUES (:line_id, :product_id, :seat_number, 1)'
        );
        foreach ($seats as $seatNumber) {
            try {
                $statement->execute([
                    'line_id' => $lineId,
                    'product_id' => $productId,
                    'seat_number' => $seatNumber,
                ]);
            } catch (PDOException $exception) {
                if (
                    ($exception->errorInfo[1] ?? null) === 2067
                    || str_contains($exception->getMessage(), 'UNIQUE constraint failed: places_reservees')
                ) {
                    throw new DomainException('Une ou plusieurs places viennent d’être réservées.');
                }
                throw $exception;
            }
        }
    }

    public static function valider(array $data, bool $partiel = false): array
    {
        $erreurs = [];

        if (!array_key_exists('client_id', $data) || $data['client_id'] === '' || $data['client_id'] === null) {
            if (!$partiel) {
                $erreurs['client_id'] = 'obligatoire';
            }
        } else {
            $clientId = filter_var(
                $data['client_id'],
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );
            if ($clientId === false) {
                $erreurs['client_id'] = 'entier positif attendu';
            }
        }

        if (array_key_exists('date_commande', $data) && $data['date_commande'] !== null && $data['date_commande'] !== '') {
            if (self::normaliserDate($data['date_commande']) === null) {
                $erreurs['date_commande'] = 'date au format AAAA-MM-JJ attendue';
            }
        }

        if (
            array_key_exists('date_limite_paiement', $data)
            && $data['date_limite_paiement'] !== null
            && $data['date_limite_paiement'] !== ''
        ) {
            if (self::normaliserDate($data['date_limite_paiement']) === null) {
                $erreurs['date_limite_paiement'] = 'date au format AAAA-MM-JJ attendue';
            }
        }

        if (array_key_exists('statut', $data) && $data['statut'] !== null && $data['statut'] !== '') {
            if (
                !is_string($data['statut'])
                || !array_key_exists($data['statut'], self::statuses())
            ) {
                $erreurs['statut'] = 'valeur parmi ' . implode(', ', array_keys(self::statuses()));
            }
        }

        return $erreurs;
    }

    public static function lister(
        PDO $database,
        ?string $statut = null,
        ?int $limite = null,
        int $decalage = 0
    ): array {
        if ($limite !== null && $limite < 0) {
            throw new InvalidArgumentException('La limite doit être positive ou nulle.');
        }
        if ($decalage < 0) {
            throw new InvalidArgumentException('Le décalage doit être positif ou nul.');
        }

        $conditions = [];
        $parameters = [];

        if ($statut !== null && $statut !== '') {
            $conditions[] = 'co.statut = :statut';
            $parameters['statut'] = $statut;
        }

        $whereClause = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
        $sql = 'SELECT co.id, co.client_id, co.date_commande, co.date_limite_paiement, co.statut,
                       c.nom AS client_nom, c.email AS client_email,
                       pa.id AS paiement_id, pa.date_paiement
                FROM commandes co
                LEFT JOIN clients c ON c.id = co.client_id
                LEFT JOIN paiements pa ON pa.commande_id = co.id'
            . $whereClause
            . ' ORDER BY co.id';

        if ($limite !== null) {
            $sql .= ' LIMIT :limite OFFSET :decalage';
        }

        $statement = $database->prepare($sql);
        foreach ($parameters as $name => $value) {
            $statement->bindValue(':' . $name, $value, PDO::PARAM_STR);
        }
        if ($limite !== null) {
            $statement->bindValue(':limite', $limite, PDO::PARAM_INT);
            $statement->bindValue(':decalage', $decalage, PDO::PARAM_INT);
        }
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function compter(PDO $database, ?string $statut = null): int
    {
        if ($statut !== null && $statut !== '') {
            $statement = $database->prepare(
                'SELECT COUNT(*) FROM commandes WHERE statut = :statut'
            );
            $statement->execute(['statut' => $statut]);

            return (int) $statement->fetchColumn();
        }

        return (int) $database->query('SELECT COUNT(*) FROM commandes')->fetchColumn();
    }

    public static function montant(PDO $database, int $commandeId): int
    {
        $statement = $database->prepare(
            'SELECT COALESCE(SUM(quantite * prix_unitaire), 0)
             FROM lignes_commande
             WHERE commande_id = :commande_id'
        );
        $statement->execute(['commande_id' => $commandeId]);

        return (int) $statement->fetchColumn();
    }

    public static function montants(PDO $database, array $commandeIds): array
    {
        $ids = [];
        foreach ($commandeIds as $commandeId) {
            $id = filter_var($commandeId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id !== false) {
                $ids[(int) $id] = true;
            }
        }

        if ($ids === []) {
            return [];
        }

        $ids = array_keys($ids);
        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        $statement = $database->prepare(
            'SELECT commande_id, COALESCE(SUM(quantite * prix_unitaire), 0) AS montant
             FROM lignes_commande
             WHERE commande_id IN (' . $placeholders . ')
             GROUP BY commande_id'
        );
        $statement->execute($ids);

        $montants = array_fill_keys($ids, 0);
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $montants[(int) $row['commande_id']] = (int) $row['montant'];
        }

        return $montants;
    }

    public static function trouver(PDO $database, int $id): ?array
    {
        $statement = $database->prepare(
            'SELECT co.id, co.client_id, co.date_commande, co.date_limite_paiement, co.statut,
                    c.nom AS client_nom, c.email AS client_email,
                    pa.id AS paiement_id, pa.date_paiement
             FROM commandes co
             LEFT JOIN clients c ON c.id = co.client_id
             LEFT JOIN paiements pa ON pa.commande_id = co.id
             WHERE co.id = :id
             GROUP BY co.id'
        );
        $statement->execute(['id' => $id]);
        $order = $statement->fetch(PDO::FETCH_ASSOC);

        return $order ?: null;
    }

    public static function creer(PDO $database, array $data): int
    {
        $dateCommande = isset($data['date_commande']) && $data['date_commande'] !== null && $data['date_commande'] !== ''
            ? self::normaliserDate($data['date_commande'])
            : null;
        if ($dateCommande === null) {
            $dateCommande = DateMetier::nowForDatabase();
        }

        $dateLimitePaiement = null;
        if (
            isset($data['date_limite_paiement'])
            && $data['date_limite_paiement'] !== null
            && $data['date_limite_paiement'] !== ''
        ) {
            $dateLimitePaiement = self::normaliserDate($data['date_limite_paiement']);
        }

        $statut = isset($data['statut']) && $data['statut'] !== null && $data['statut'] !== ''
            ? (string) $data['statut']
            : 'en_attente';
        $idempotencyToken = isset($data['idempotency_token']) && is_string($data['idempotency_token'])
            ? $data['idempotency_token']
            : null;

        $statement = $database->prepare(
            'INSERT INTO commandes
                (client_id, date_commande, date_limite_paiement, statut, idempotency_token)
             VALUES
                (:client_id, :date_commande, :date_limite_paiement, :statut, :idempotency_token)'
        );
        $statement->execute([
            'client_id' => (int) $data['client_id'],
            'date_commande' => $dateCommande,
            'date_limite_paiement' => $dateLimitePaiement,
            'statut' => $statut,
            'idempotency_token' => $idempotencyToken,
        ]);

        return (int) $database->lastInsertId();
    }

    public static function modifier(PDO $database, int $id, array $data): bool
    {
        $set = [];
        $params = [];

        if (array_key_exists('client_id', $data)) {
            $set[] = 'client_id = :client_id';
            $params['client_id'] = (int) $data['client_id'];
        }
        if (array_key_exists('date_commande', $data)) {
            $dateCommande = self::normaliserDate($data['date_commande']);
            if ($dateCommande !== null) {
                $set[] = 'date_commande = :date_commande';
                $params['date_commande'] = $dateCommande;
            }
        }
        if (array_key_exists('date_limite_paiement', $data)) {
            if ($data['date_limite_paiement'] === null || $data['date_limite_paiement'] === '') {
                $set[] = 'date_limite_paiement = NULL';
            } else {
                $dateLimite = self::normaliserDate($data['date_limite_paiement']);
                if ($dateLimite !== null) {
                    $set[] = 'date_limite_paiement = :date_limite_paiement';
                    $params['date_limite_paiement'] = $dateLimite;
                }
            }
        }
        if (array_key_exists('statut', $data)) {
            $set[] = 'statut = :statut';
            $params['statut'] = (string) $data['statut'];
        }

        if (!$set) {
            return false;
        }

        $params['id'] = $id;
        $statement = $database->prepare(
            'UPDATE commandes SET ' . implode(', ', $set) . ' WHERE id = :id'
        );
        $statement->execute($params);

        return $statement->rowCount() > 0;
    }

    public static function supprimer(PDO $database, int $id): bool
    {
        $statement = $database->prepare('DELETE FROM commandes WHERE id = :id');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }

    private static function normaliserDate($value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $value = trim($value);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1) {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            if ($date !== false && $date->format('Y-m-d') === $value) {
                return $value . ' 00:00:00';
            }

            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}$/', $value) === 1) {
            $value = str_replace('T', ' ', $value);
        }

        $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $value);
        $errors = DateTimeImmutable::getLastErrors();
        if (
            $date !== false
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
            && $date->format('Y-m-d H:i:s') === $value
        ) {
            return $value;
        }

        return null;
    }
}
