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
        int $requestedPage
    ): array {
        $conditions = [];
        $parameters = [];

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

        $whereClause = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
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
            'SELECT id, nom, telephone, email, adresse, date_creation
             FROM clients
             WHERE id = :id'
        );
        $statement->execute(['id' => $id]);
        $client = $statement->fetch();

        return $client ?: null;
    }

    public static function ordersWithLines(PDO $database, int $clientId): array
    {
        $statement = $database->prepare(
            'SELECT co.id, co.date_commande, co.statut,
                    lc.id AS ligne_id, lc.quantite, lc.prix_unitaire,
                    p.nom AS produit_nom
             FROM commandes co
             LEFT JOIN lignes_commande lc ON lc.commande_id = co.id
             LEFT JOIN produits p ON p.id = lc.produit_id
             WHERE co.client_id = :client_id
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
                ];
            }
        }

        return array_values($orders);
    }
}
