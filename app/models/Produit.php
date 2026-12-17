<?php

class Produit
{
    private const PAGE_SIZE = 20;

    public static function paginate(
        PDO $database,
        string $search,
        ?int $categoryId,
        string $activeFilter,
        string $sort,
        string $direction,
        int $requestedPage,
        bool $includeInactive,
        string $stockFilter = ''
    ): array {
        $conditions = [];
        $parameters = [];

        if ($stockFilter === 'bas') {
            $conditions[] = "p.actif = 1 AND p.date_depart >= :now AND p.prix > 0
                AND strftime('%Y-%m-%d %H:%M:%S', p.date_depart) = p.date_depart";
            $parameters['now'] = DateMetier::nowForDatabase();
            $conditions[] = '(p.places_totales > 0 AND (
                p.places_totales - (
                    SELECT COUNT(*)
                    FROM places_reservees pr_stock
                    WHERE pr_stock.produit_id = p.id AND pr_stock.active = 1
                )
            ) * 4 < p.places_totales)';
        } elseif (!$includeInactive || $activeFilter === 'actif') {
            $conditions[] = "p.actif = 1 AND p.date_depart >= :now AND p.prix > 0
                AND strftime('%Y-%m-%d %H:%M:%S', p.date_depart) = p.date_depart";
            $parameters['now'] = DateMetier::nowForDatabase();
        } elseif ($activeFilter === 'inactif') {
            $conditions[] = 'p.actif = 0';
        }

        if ($categoryId !== null) {
            $conditions[] = 'p.categorie_id = :categorie_id';
            $parameters['categorie_id'] = $categoryId;
        }

        if ($search !== '') {
            $escapedSearch = strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']);
            $conditions[] = "(p.nom LIKE :nom ESCAPE '!'
                OR p.description LIKE :description ESCAPE '!'
                OR c.nom LIKE :categorie ESCAPE '!')";
            $pattern = '%' . $escapedSearch . '%';
            $parameters['nom'] = $pattern;
            $parameters['description'] = $pattern;
            $parameters['categorie'] = $pattern;
        }

        array_unshift($conditions, 'p.deleted_at IS NULL');
        $whereClause = ' WHERE ' . implode(' AND ', $conditions);
        $count = $database->prepare(
            'SELECT COUNT(*) FROM produits p JOIN categories c ON c.id = p.categorie_id'
            . $whereClause
        );
        $count->execute($parameters);
        $total = (int) $count->fetchColumn();
        $totalPages = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = min(max(1, $requestedPage), $totalPages);
        $offset = ($page - 1) * self::PAGE_SIZE;

        $sortColumns = [
            'nom' => 'p.nom COLLATE NOCASE',
            'categorie' => 'c.nom COLLATE NOCASE',
            'prix' => 'p.prix',
            'actif' => 'p.actif',
        ];
        $sortColumn = $sortColumns[$sort] ?? $sortColumns['nom'];
        $sortDirection = $direction === 'desc' ? 'DESC' : 'ASC';

        $parameters['now'] = DateMetier::nowForDatabase();
        $statement = $database->prepare(
            'SELECT p.id, p.nom, p.description, p.prix, p.actif,
                    p.date_depart, p.places_totales,
                    CASE
                        WHEN p.actif = 1 AND p.date_depart >= :now AND p.prix > 0
                             AND strftime(\'%Y-%m-%d %H:%M:%S\', p.date_depart) = p.date_depart
                        THEN MAX(0, p.places_totales - (
                            SELECT COUNT(*) FROM places_reservees pr
                            WHERE pr.produit_id = p.id AND pr.active = 1
                        ))
                        ELSE 0
                    END AS places_disponibles,
                    c.id AS categorie_id, c.nom AS categorie_nom
             FROM produits p
             JOIN categories c ON c.id = p.categorie_id'
            . $whereClause .
            ' ORDER BY ' . $sortColumn . ' ' . $sortDirection . ', p.id
              LIMIT :limit OFFSET :offset'
        );
        foreach ($parameters as $name => $value) {
            $statement->bindValue(':' . $name, $value, PDO::PARAM_STR);
        }
        $statement->bindValue(':limit', self::PAGE_SIZE, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return [
            'products' => $statement->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
            'page' => $page,
            'totalPages' => $totalPages,
        ];
    }

    public static function findById(PDO $database, int $id): ?array
    {
        $statement = $database->prepare(
            'SELECT p.id, p.nom, p.description, p.prix, p.actif,
                    p.date_depart, p.places_totales,
                    CASE
                        WHEN p.actif = 1 AND p.date_depart >= :now AND p.prix > 0
                             AND strftime(\'%Y-%m-%d %H:%M:%S\', p.date_depart) = p.date_depart
                        THEN MAX(0, p.places_totales - (
                            SELECT COUNT(*) FROM places_reservees pr
                            WHERE pr.produit_id = p.id AND pr.active = 1
                        ))
                        ELSE 0
                    END AS places_disponibles,
                    p.categorie_id, c.nom AS categorie_nom
             FROM produits p
             JOIN categories c ON c.id = p.categorie_id
             WHERE p.id = :id AND p.deleted_at IS NULL'
        );
        $statement->execute(['id' => $id, 'now' => DateMetier::nowForDatabase()]);
        $product = $statement->fetch(PDO::FETCH_ASSOC);

        return $product ?: null;
    }

    public static function activeForOrders(PDO $database, array $existingProductIds = []): array
    {
        $conditions = [
            "(actif = 1 AND prix > 0 AND date_depart <> '' AND date_depart >= :now
              AND strftime('%Y-%m-%d %H:%M:%S', date_depart) = date_depart
              AND places_totales > (
                SELECT COUNT(*) FROM places_reservees pr
                WHERE pr.produit_id = produits.id AND pr.active = 1
            ))",
        ];
        $parameters = [];
        if ($existingProductIds) {
            $placeholders = [];
            foreach (array_values($existingProductIds) as $index => $productId) {
                $placeholder = ':existing_' . $index;
                $placeholders[] = $placeholder;
                $parameters['existing_' . $index] = (int) $productId;
            }
            $conditions[] = 'id IN (' . implode(', ', $placeholders) . ')';
        }

        $statement = $database->prepare(
            'SELECT id, nom, prix, actif, date_depart, places_totales FROM produits
             WHERE deleted_at IS NULL
               AND (' . implode(' OR ', $conditions) . ')
             ORDER BY nom COLLATE NOCASE, id'
        );
        $parameters['now'] = $parameters['now'] ?? DateMetier::nowForDatabase();
        $statement->execute($parameters);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function availableSeatMap(PDO $database, array $products, ?int $orderId = null): array
    {
        $seatMap = [];
        $productIds = [];
        foreach ($products as $product) {
            $productId = (int) $product['id'];
            $productIds[] = $productId;
            $seatMap[$productId] = [];
        }
        if (!$productIds) {
            return $seatMap;
        }

        $placeholders = implode(', ', array_fill(0, count($productIds), '?'));
        $statement = $database->prepare(
            'SELECT pr.produit_id, pr.numero_place
             FROM places_reservees pr
             WHERE pr.active = 1
               AND pr.produit_id IN (' . $placeholders . ')
               AND (
                   ? IS NULL
                   OR NOT EXISTS (
                       SELECT 1
                       FROM lignes_commande lc
                       JOIN commandes co ON co.id = lc.commande_id
                       WHERE lc.id = pr.ligne_commande_id AND co.id = ?
                   )
               )'
        );
        $statement->execute([...$productIds, $orderId, $orderId]);
        $occupied = [];
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $seat) {
            $occupied[(int) $seat['produit_id']][(int) $seat['numero_place']] = true;
        }

        foreach ($products as $product) {
            $productId = (int) $product['id'];
            for ($seatNumber = 1; $seatNumber <= (int) $product['places_totales']; $seatNumber++) {
                if (!isset($occupied[$productId][$seatNumber])) {
                    $seatMap[$productId][] = $seatNumber;
                }
            }
        }

        return $seatMap;
    }

    public static function categoryExists(PDO $database, int $categoryId): bool
    {
        $statement = $database->prepare('SELECT 1 FROM categories WHERE id = :id');
        $statement->execute(['id' => $categoryId]);

        return $statement->fetchColumn() !== false;
    }

    public static function create(PDO $database, array $values): int
    {
        $statement = $database->prepare(
            'INSERT INTO produits
                (categorie_id, nom, description, prix, date_depart, places_totales, actif)
             VALUES
                (:categorie_id, :nom, :description, :prix, :date_depart, :places_totales, :actif)'
        );
        $statement->execute([
            'categorie_id' => $values['categorie_id'],
            'nom' => $values['nom'],
            'description' => $values['description'] !== '' ? $values['description'] : null,
            'prix' => $values['prix'],
            'date_depart' => $values['date_depart'],
            'places_totales' => $values['places_totales'],
            'actif' => $values['actif'],
        ]);

        return (int) $database->lastInsertId();
    }

    public static function update(PDO $database, int $id, array $values): void
    {
        $statement = $database->prepare(
            'UPDATE produits
             SET categorie_id = :categorie_id, nom = :nom, description = :description,
                 prix = :prix, date_depart = :date_depart, places_totales = :places_totales,
                 actif = :actif
             WHERE id = :id'
        );
        $statement->execute([
            'categorie_id' => $values['categorie_id'],
            'nom' => $values['nom'],
            'description' => $values['description'] !== '' ? $values['description'] : null,
            'prix' => $values['prix'],
            'date_depart' => $values['date_depart'],
            'places_totales' => $values['places_totales'],
            'actif' => $values['actif'],
            'id' => $id,
        ]);
    }

    public static function orderLineCount(PDO $database, int $id): int
    {
        $statement = $database->prepare(
            'SELECT COUNT(*) FROM lignes_commande WHERE produit_id = :id'
        );
        $statement->execute(['id' => $id]);

        return (int) $statement->fetchColumn();
    }

    public static function maxActiveSeatNumber(PDO $database, int $id): int
    {
        $statement = $database->prepare(
            'SELECT COALESCE(MAX(numero_place), 0)
             FROM places_reservees
             WHERE produit_id = :id AND active = 1'
        );
        $statement->execute(['id' => $id]);

        return (int) $statement->fetchColumn();
    }

    public static function setActive(PDO $database, int $id, int $active): bool
    {
        $statement = $database->prepare(
            'UPDATE produits SET actif = :actif WHERE id = :id'
        );
        $statement->execute(['actif' => $active, 'id' => $id]);

        return $statement->rowCount() === 1;
    }

    public static function trashed(PDO $database): array
    {
        return $database->query(
            'SELECT id, nom, date_depart, deleted_at
             FROM produits
             WHERE deleted_at IS NOT NULL
             ORDER BY deleted_at DESC, id DESC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function archive(PDO $database, int $id, ?int $actorUserId = null): bool
    {
        $database->beginTransaction();
        try {
            $statement = $database->prepare(
                'UPDATE produits
                 SET deleted_at = CURRENT_TIMESTAMP, actif = 0
                 WHERE id = :id AND deleted_at IS NULL'
            );
            $statement->execute(['id' => $id]);
            if ($statement->rowCount() !== 1) {
                $database->rollBack();
                return false;
            }

            AuditLog::record($database, $actorUserId, 'trip.archived', 'produit', $id);
            $database->commit();
            return true;
        } catch (Throwable $exception) {
            if ($database->inTransaction()) {
                $database->rollBack();
            }
            throw $exception;
        }
    }


    public static function purge(PDO $database, int $id, ?int $actorUserId = null): bool
    {
        $database->beginTransaction();
        try {
            $statement = $database->prepare(
                'SELECT id FROM produits WHERE id = :id AND deleted_at IS NOT NULL'
            );
            $statement->execute(['id' => $id]);
            if (!$statement->fetchColumn()) {
                $database->rollBack();
                return false;
            }

            $linesStatement = $database->prepare(
                'SELECT COUNT(*) FROM lignes_commande WHERE produit_id = :produit_id'
            );
            $linesStatement->execute(['produit_id' => $id]);
            $seatsStatement = $database->prepare(
                'SELECT COUNT(*) FROM places_reservees WHERE produit_id = :produit_id'
            );
            $seatsStatement->execute(['produit_id' => $id]);

            if ((int) $linesStatement->fetchColumn() > 0 || (int) $seatsStatement->fetchColumn() > 0) {
                throw new DomainException(
                    'Ce voyage possède des réservations : conservez-le pour préserver l’historique.'
                );
            }

            $deleteStatement = $database->prepare(
                'DELETE FROM produits WHERE id = :id AND deleted_at IS NOT NULL'
            );
            $deleteStatement->execute(['id' => $id]);
            if ($deleteStatement->rowCount() !== 1) {
                $database->rollBack();
                return false;
            }

            AuditLog::record(
                $database,
                $actorUserId,
                'trip.permanently_deleted',
                'produit',
                $id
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

    public static function restore(PDO $database, int $id, ?int $actorUserId = null): bool
    {
        $database->beginTransaction();
        try {
            $statement = $database->prepare(
                'UPDATE produits
                 SET deleted_at = NULL, actif = 0
                 WHERE id = :id AND deleted_at IS NOT NULL'
            );
            $statement->execute(['id' => $id]);
            if ($statement->rowCount() !== 1) {
                $database->rollBack();
                return false;
            }

            AuditLog::record($database, $actorUserId, 'trip.restored', 'produit', $id);
            $database->commit();
            return true;
        } catch (Throwable $exception) {
            if ($database->inTransaction()) {
                $database->rollBack();
            }
            throw $exception;
        }
    }
}
