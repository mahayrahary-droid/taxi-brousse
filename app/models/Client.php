<?php

class Client
{
    private const PAGE_SIZE = 20;

    public static function paginate(
        PDO $database,
        string $search,
        string $filter,
        string $sort,
        string $direction,
        int $requestedPage,
        ?int $userId = null
    ): array {
        $conditions = [];
        $parameters = [];

        if ($userId !== null) {
            $conditions[] = 'c.utilisateur_id = :utilisateur_id';
            $parameters['utilisateur_id'] = $userId;
        }

        if ($search !== '') {
            $escapedSearch = strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']);
            $searchPattern = '%' . $escapedSearch . '%';
            $conditions[] = "(c.nom LIKE :nom ESCAPE '!'
                OR c.email LIKE :email ESCAPE '!'
                OR c.telephone LIKE :telephone ESCAPE '!')";
            $parameters['nom'] = $searchPattern;
            $parameters['email'] = $searchPattern;
            $parameters['telephone'] = $searchPattern;
        }

        if ($filter === 'avec_commandes') {
            $conditions[] = 'EXISTS (
                SELECT 1 FROM commandes filtre_commandes
                WHERE filtre_commandes.client_id = c.id
            )';
        } elseif ($filter === 'sans_commandes') {
            $conditions[] = 'NOT EXISTS (
                SELECT 1 FROM commandes filtre_commandes
                WHERE filtre_commandes.client_id = c.id
            )';
        }

        array_unshift($conditions, 'c.deleted_at IS NULL');
        $whereClause = ' WHERE ' . implode(' AND ', $conditions);
        $countStatement = $database->prepare('SELECT COUNT(*) FROM clients c' . $whereClause);
        $countStatement->execute($parameters);
        $total = (int) $countStatement->fetchColumn();
        $totalPages = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = min(max(1, $requestedPage), $totalPages);
        $offset = ($page - 1) * self::PAGE_SIZE;

        $sortColumns = [
            'nom' => 'c.nom COLLATE NOCASE',
            'email' => 'c.email COLLATE NOCASE',
            'date_creation' => 'c.date_creation',
            'nombre_commandes' => 'COUNT(cmd.id)',
        ];
        $sortColumn = $sortColumns[$sort] ?? $sortColumns['nom'];
        $sortDirection = $direction === 'desc' ? 'DESC' : 'ASC';

        $statement = $database->prepare(
            'SELECT c.id, c.nom, c.telephone, c.email, c.date_creation,
                    COUNT(cmd.id) AS nombre_commandes
             FROM clients c
             LEFT JOIN commandes cmd ON cmd.client_id = c.id'
            . $whereClause .
            ' GROUP BY c.id
              ORDER BY ' . $sortColumn . ' ' . $sortDirection . ', c.id ASC
              LIMIT :limit OFFSET :offset'
        );
        foreach ($parameters as $name => $value) {
            $statement->bindValue(':' . $name, $value, PDO::PARAM_STR);
        }
        $statement->bindValue(':limit', self::PAGE_SIZE, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return [
            'clients' => $statement->fetchAll(),
            'total' => $total,
            'page' => $page,
            'totalPages' => $totalPages,
        ];
    }

    public static function findById(PDO $database, int $id): ?array
    {
        $statement = $database->prepare(
            'SELECT id, nom, telephone, email, adresse, utilisateur_id, date_creation
             FROM clients
             WHERE id = :id AND deleted_at IS NULL'
        );
        $statement->execute(['id' => $id]);
        $client = $statement->fetch();

        return $client ?: null;
    }

    public static function findByUserId(PDO $database, int $userId): ?array
    {
        $statement = $database->prepare(
            'SELECT id, nom, telephone, email, adresse, utilisateur_id, date_creation
             FROM clients
             WHERE utilisateur_id = :utilisateur_id AND deleted_at IS NULL'
        );
        $statement->execute(['utilisateur_id' => $userId]);
        $client = $statement->fetch();

        return $client ?: null;
    }

    public static function forSelect(PDO $database): array
    {
        return $database->query(
            'SELECT id, nom FROM clients
             WHERE deleted_at IS NULL
             ORDER BY nom COLLATE NOCASE, id'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function trashed(PDO $database): array
    {
        return $database->query(
            'SELECT id, nom, telephone, email, deleted_at
             FROM clients
             WHERE deleted_at IS NOT NULL
             ORDER BY deleted_at DESC, id DESC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function archive(PDO $database, int $id, ?int $actorUserId = null): bool
    {
        $database->beginTransaction();
        try {
            $statement = $database->prepare(
                'UPDATE clients
                 SET deleted_at = CURRENT_TIMESTAMP
                 WHERE id = :id AND utilisateur_id IS NULL AND deleted_at IS NULL'
            );
            $statement->execute(['id' => $id]);
            if ($statement->rowCount() !== 1) {
                $database->rollBack();
                return false;
            }

            AuditLog::record($database, $actorUserId, 'client.archived', 'client', $id);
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
                'UPDATE clients
                 SET deleted_at = NULL
                 WHERE id = :id AND deleted_at IS NOT NULL'
            );
            $statement->execute(['id' => $id]);
            if ($statement->rowCount() !== 1) {
                $database->rollBack();
                return false;
            }

            AuditLog::record($database, $actorUserId, 'client.restored', 'client', $id);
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
                'SELECT id, utilisateur_id
                 FROM clients
                 WHERE id = :id AND deleted_at IS NOT NULL'
            );
            $statement->execute(['id' => $id]);
            $client = $statement->fetch(PDO::FETCH_ASSOC);

            if (!$client) {
                $database->rollBack();
                return false;
            }

            if ($client['utilisateur_id'] !== null) {
                throw new DomainException(
                    'Cette fiche est liée à un compte utilisateur : supprimez d’abord le compte.'
                );
            }

            $ordersStatement = $database->prepare(
                'SELECT COUNT(*) FROM commandes WHERE client_id = :client_id'
            );
            $ordersStatement->execute(['client_id' => $id]);
            if ((int) $ordersStatement->fetchColumn() > 0) {
                throw new DomainException(
                    'Cette fiche possède des commandes : conservez-la pour préserver l’historique.'
                );
            }

            $deleteStatement = $database->prepare(
                'DELETE FROM clients WHERE id = :id AND deleted_at IS NOT NULL'
            );
            $deleteStatement->execute(['id' => $id]);
            if ($deleteStatement->rowCount() !== 1) {
                $database->rollBack();
                return false;
            }

            AuditLog::record(
                $database,
                $actorUserId,
                'client.permanently_deleted',
                'client',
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

    public static function syncLinkedProfile(
        PDO $database,
        int $userId,
        string $name,
        string $email
    ): void {
        $statement = $database->prepare(
            'UPDATE clients
             SET nom = :nom, email = :email
             WHERE utilisateur_id = :utilisateur_id'
        );
        $statement->execute([
            'nom' => $name,
            'email' => $email,
            'utilisateur_id' => $userId,
        ]);
    }

    public static function create(PDO $database, array $values): int
    {
        $statement = $database->prepare(
            'INSERT INTO clients (nom, telephone, email, adresse, utilisateur_id)
             VALUES (:nom, :telephone, :email, :adresse, :utilisateur_id)'
        );
        $statement->execute([
            'nom' => $values['nom'],
            'telephone' => $values['telephone'] !== '' ? $values['telephone'] : null,
            'email' => $values['email'] !== '' ? $values['email'] : null,
            'adresse' => $values['adresse'] !== '' ? $values['adresse'] : null,
            'utilisateur_id' => $values['utilisateur_id'],
        ]);

        return (int) $database->lastInsertId();
    }

    public static function update(PDO $database, int $id, array $values): void
    {
        $statement = $database->prepare(
            'UPDATE clients
             SET nom = :nom, telephone = :telephone, email = :email,
                 adresse = :adresse, utilisateur_id = :utilisateur_id
             WHERE id = :id'
        );
        $statement->execute([
            'nom' => $values['nom'],
            'telephone' => $values['telephone'] !== '' ? $values['telephone'] : null,
            'email' => $values['email'] !== '' ? $values['email'] : null,
            'adresse' => $values['adresse'] !== '' ? $values['adresse'] : null,
            'utilisateur_id' => $values['utilisateur_id'],
            'id' => $id,
        ]);
    }

    public static function ordersWithLines(PDO $database, int $clientId): array
    {
        $statement = $database->prepare(
            'SELECT co.id, co.date_commande, co.statut,
                    lc.id AS ligne_id, lc.quantite, lc.prix_unitaire,
                    p.nom AS produit_nom,
                    GROUP_CONCAT(pr.numero_place, ',') AS places
             FROM commandes co
             LEFT JOIN lignes_commande lc ON lc.commande_id = co.id
             LEFT JOIN produits p ON p.id = lc.produit_id
             LEFT JOIN places_reservees pr ON pr.ligne_commande_id = lc.id
             WHERE co.client_id = :client_id
             GROUP BY co.id, lc.id
             ORDER BY co.date_commande DESC, co.id DESC, p.nom COLLATE NOCASE'
        );
        $statement->execute(['client_id' => $clientId]);

        $orders = [];
        foreach ($statement->fetchAll() as $row) {
            $orderId = (int) $row['id'];
            if (!isset($orders[$orderId])) {
                $orders[$orderId] = [
                    'id' => $orderId,
                    'date_commande' => $row['date_commande'],
                    'statut' => $row['statut'],
                    'lignes' => [],
                ];
            }

            if ($row['ligne_id'] !== null) {
                $orders[$orderId]['lignes'][] = [
                    'nom' => $row['produit_nom'],
                    'quantite' => (int) $row['quantite'],
                    'prix_unitaire' => (int) $row['prix_unitaire'],
                    'places' => $row['places'] === null
                        ? []
                        : array_map('intval', explode(',', $row['places'])),
                ];
            }
        }

        return array_values($orders);
    }
}
