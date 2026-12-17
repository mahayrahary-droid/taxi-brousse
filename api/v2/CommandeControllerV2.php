<?php

class CommandeControllerV2
{
    public static function lister(): void
    {
        $database = Flight::app()->get('db');
        $statut = isset($_GET['statut']) && is_string($_GET['statut']) && $_GET['statut'] !== ''
            ? $_GET['statut']
            : null;
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $limite = min(100, max(1, (int) ($_GET['limite'] ?? 10)));
        $decalage = ($page - 1) * $limite;

        $liste = Commande::lister($database, $statut, $limite, $decalage);
        $total = Commande::compter($database, $statut);

        Reponse::ok([
            'data' => $liste,
            'meta' => [
                'page' => $page,
                'limite' => $limite,
                'total' => $total,
            ],
        ]);
    }

    public static function lire($id): void
    {
        $orderId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($orderId === false) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        $database = Flight::app()->get('db');
        $order = Commande::trouver($database, (int) $orderId);
        if ($order === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        Reponse::ok($order);
    }
}
