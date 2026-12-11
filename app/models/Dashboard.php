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
}
