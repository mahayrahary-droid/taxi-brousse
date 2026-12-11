<?php

class Dashboard
{
    public static function clientCount(PDO $database): int
    {
        return (int) $database->query(
            'SELECT COUNT(*) FROM clients WHERE deleted_at IS NULL'
        )->fetchColumn();
    }

    public static function orderCountToday(PDO $database): int
    {
        $statement = $database->prepare(
            'SELECT COUNT(*) FROM commandes WHERE date(date_commande) = :today'
        );
        $statement->execute(['today' => DateMetier::now()->format('Y-m-d')]);
        return (int) $statement->fetchColumn();
    }

    public static function pendingOrderCount(PDO $database): int
    {
        return (int) $database->query(
            "SELECT COUNT(*) FROM commandes WHERE statut = 'en_attente'"
        )->fetchColumn();
    }

    public static function confirmedOrderValue(PDO $database): int
    {
        return (int) $database->query(
            "SELECT COALESCE(SUM(lc.quantite * lc.prix_unitaire), 0)
             FROM commandes co
             JOIN lignes_commande lc ON lc.commande_id = co.id
             WHERE co.statut = 'confirmee'"
        )->fetchColumn();
    }

    public static function dailyOrderCounts(PDO $database): array
    {
        $today = DateMetier::now()->setTime(0, 0);
        $firstDay = $today->modify('-6 days');
        $statement = $database->prepare(
            "SELECT date(date_commande) AS jour, COUNT(*) AS nombre
             FROM commandes
             WHERE date(date_commande) BETWEEN :first_day AND :today
             GROUP BY date(date_commande)"
        );
        $statement->execute([
            'first_day' => $firstDay->format('Y-m-d'),
            'today' => $today->format('Y-m-d'),
        ]);
        $counts = [];
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $counts[$row['jour']] = (int) $row['nombre'];
        }

        $days = [];
        for ($day = $firstDay; $day <= $today; $day = $day->modify('+1 day')) {
            $date = $day->format('Y-m-d');
            $days[] = [
                'date' => $date,
                'label' => $day->format('d/m'),
                'count' => $counts[$date] ?? 0,
            ];
        }

        return $days;
    }

    public static function alerts(PDO $database): array
    {
        $now = DateMetier::nowForDatabase();

        $lowStockStatement = $database->prepare(
            "SELECT COUNT(*)
             FROM produits p
             WHERE p.deleted_at IS NULL
               AND p.actif = 1
               AND p.prix > 0
               AND p.places_totales > 0
               AND p.date_depart >= :now
               AND strftime('%Y-%m-%d %H:%M:%S', p.date_depart) = p.date_depart
               AND (
                   p.places_totales - (
                       SELECT COUNT(*)
                       FROM places_reservees pr
                       WHERE pr.produit_id = p.id AND pr.active = 1
                   )
               ) * 4 < p.places_totales"
        );
        $lowStockStatement->execute(['now' => $now]);

        $lateOrderStatement = $database->prepare(
            "SELECT COUNT(*)
             FROM commandes co
             LEFT JOIN paiements pa ON pa.commande_id = co.id
             WHERE co.statut <> 'annulee'
               AND pa.id IS NULL
               AND co.date_limite_paiement IS NOT NULL
               AND co.date_limite_paiement < :now"
        );
        $lateOrderStatement->execute(['now' => $now]);

        return [
            'lowStockCount' => (int) $lowStockStatement->fetchColumn(),
            'lateOrderCount' => (int) $lateOrderStatement->fetchColumn(),
        ];
    }
}
