<?php

class CommandeModel
{
    public static function lister(PDO $database, string $search = '', string $status = '', string $fromDate = '', string $toDate = '', string $sort = 'date_commande', string $direction = 'desc', int $page = 1, int $limit = 20, int $clientId = null): array
    {
        $conditions = [];
        $parameters = [];

        if (!empty($search)) {
            $escapedSearch = strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']);
            $pattern = '%' . $escapedSearch . '%';
            $conditions[] = "(
                CAST(id AS TEXT) LIKE :search_id
                OR client_nom LIKE :search_nom
                OR client_email LIKE :search_email
            )";
            $parameters[':search_id'] = $pattern;
            $parameters[':search_nom'] = $pattern;
            $parameters[':search_email'] = $pattern;
        }

        if (!empty($status)) {
            $conditions[] = 'statut = :status';
            $parameters[':status'] = $status;
        }

        if (!empty($fromDate)) {
            $conditions[] = "date(date_commande) >= date(:from_date)";
            $parameters[':from_date'] = $fromDate;
        }

        if (!empty($toDate)) {
            $conditions[] = "date(date_commande) <= date(:to_date)";
            $parameters[':to_date'] = $toDate;
        }

        if ($clientId !== null) {
            $conditions[] = 'client_id = :client_id';
            $parameters[':client_id'] = $clientId;
        }

        $whereClause = !empty($conditions) ? ' WHERE ' . implode(' AND ', $conditions) : '';

        $statement = $database->prepare(
            'SELECT co.id, co.client_id, co.date_commande, co.statut,
                    c.nom AS client_nom, c.email AS client_email,
                    pa.id AS paiement_id
             FROM commandes co
             LEFT JOIN clients c ON c.id = co.client_id
             LEFT JOIN paiements pa ON pa.commande_id = co.id' . $whereClause
        );

        foreach ($parameters as $name => $value) {
            $statement->bindValue($name, $value, PDO::PARAM_STR);
        }

        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function compter(PDO $database, string $status = '', string $fromDate = '', string $toDate = '', int $clientId = null): int
    {
        $conditions = [];
        $parameters = [];

        if (!empty($status)) {
            $conditions[] = 'statut = :status';
            $parameters[':status'] = $status;
        }

        if (!empty($fromDate)) {
            $conditions[] = "date(date_commande) >= date(:from_date)";
            $parameters[':from_date'] = $fromDate;
        }

        if (!empty($toDate)) {
            $conditions[] = "date(date_commande) <= date(:to_date)";
            $parameters[':to_date'] = $toDate;
        }

        if ($clientId !== null) {
            $conditions[] = 'client_id = :client_id';
            $parameters[':client_id'] = $clientId;
        }

        $whereClause = !empty($conditions) ? ' WHERE ' . implode(' AND ', $conditions) : '';

        $statement = $database->prepare(
            'SELECT COUNT(*) AS total
             FROM commandes co
             LEFT JOIN clients c ON c.id = co.client_id
             LEFT JOIN paiements pa ON pa.commande_id = co.id' . $whereClause
        );

        foreach ($parameters as $name => $value) {
            $statement->bindValue($name, $value, PDO::PARAM_STR);
        }

        $statement->execute();

        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return (int) ($row['total'] ?? 0);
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
        $statement->execute([':id' => $id]);

        $order = $statement->fetch(PDO::FETCH_ASSOC);

        return $order ?: null;
    }

    public static function creer(PDO $database, int $clientId, string $dateCommande, string $dateLimitePaiement, string $statut = 'en_attente', ?string $idempotencyToken = null): int
    {
        $statement = $database->prepare(
            'INSERT INTO commandes
                 (client_id, date_commande, date_limite_paiement, statut, idempotency_token)
             VALUES
                 (:client_id, :date_commande, :date_limite_paiement, :statut, :idempotency_token)'
        );
        $statement->execute([
            ':client_id' => $clientId,
            ':date_commande' => $dateCommande,
            ':date_limite_paiement' => $dateLimitePaiement,
            ':statut' => $statut,
            ':idempotency_token' => $idempotencyToken,
        ]);

        return (int) $database->lastInsertId();
    }

    public static function modifier(PDO $database, int $id, array $data): bool
    {
        $set = [];
        $params = [];

        if (isset($data['client_id'])) {
            $set[] = 'client_id = :client_id';
            $params[':client_id'] = $data['client_id'];
        }
        if (isset($data['date_commande'])) {
            $set[] = 'date_commande = :date_commande';
            $params[':date_commande'] = $data['date_commande'];
        }
        if (isset($data['date_limite_paiement'])) {
            $set[] = 'date_limite_paiement = :date_limite_paiement';
            $params[':date_limite_paiement'] = $data['date_limite_paiement'];
        }
        if (isset($data['statut'])) {
            $set[] = 'statut = :statut';
            $params[':statut'] = $data['statut'];
        }

        if (empty($set)) {
            return false;
        }

        $setClause = implode(', ', $set);
        $params[':id'] = $id;

        $statement = $database->prepare(
            'UPDATE commandes SET ' . $setClause . ' WHERE id = :id'
        );

        return $statement->execute($params) !== false;
    }

    public static function supprimer(PDO $database, int $id): bool
    {
        $statement = $database->prepare('DELETE FROM commandes WHERE id = :id');
        $statement->execute([':id' => $id]);

        return $statement->rowCount() > 0;
    }
}