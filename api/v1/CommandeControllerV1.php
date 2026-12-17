<?php

class CommandeControllerV1
{
    public static function lister(): void
    {
        $database = Flight::app()->get('db');
        $model = new CommandeModel();
        $liste = $model->lister(
            $database,
            $_GET['q'] ?? '',
            $_GET['statut'] ?? '',
            $_GET['du'] ?? '',
            $_GET['au'] ?? '',
            $_GET['tri'] ?? 'date_commande',
            $_GET['ordre'] ?? 'desc',
            max(1, (int) ($_GET['page'] ?? 1)),
            min(100, (int) ($_GET['limite'] ?? 20)),
            null
        );
        Reponse::ok([
            'data' => $liste,
            'meta' => [
                'page' => max(1, (int) ($_GET['page'] ?? 1)),
                'limite' => min(100, (int) ($_GET['limite'] ?? 20)),
                'total' => $model->compter(
                    $database,
                    $_GET['statut'] ?? '',
                    $_GET['du'] ?? '',
                    $_GET['au'] ?? '',
                    null
                ),
            ],
        ]);
    }

    public static function lire(int $id): void
    {
        $database = Flight::app()->get('db');
        $model = new CommandeModel();
        $order = $model->trouver($database, $id);

        if ($order === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        Reponse::ok($order);
    }

    public static function creer(): void
    {
        $database = Flight::app()->get('db');
        $data = json_decode(Flight::request()->getBody(), true);

        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }

        if (!isset($data['client_id']) || !is_numeric($data['client_id'])) {
            Reponse::erreur('client_id est obligatoire', 400);
            return;
        }

        $clientId = (int) $data['client_id'];
        $dateCommande = $data['date_commande'] ?? DateMetier::now();
        $dateLimitePaiement = $data['date_limite_paiement'] ?? '';
        $statut = $data['statut'] ?? 'en_attente';

        $orderId = CommandeModel::creer(
            $database,
            $clientId,
            $dateCommande,
            $dateLimitePaiement,
            $statut
        );

        Flight::response()->header('Location', "/api/v1/commandes/$orderId");
        Reponse::ok(['id' => $orderId], 201);
    }

    public static function modifier(int $id): void
    {
        $database = Flight::app()->get('db');
        $model = new CommandeModel();
        $order = $model->trouver($database, $id);

        if ($order === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        $data = json_decode(Flight::request()->getBody(), true);

        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }

        if ($model->modifier($database, $id, $data)) {
            Reponse::ok(['id' => $id, 'statut' => $order['statut']]);
        } else {
            Reponse::erreur('Aucune modification effectuée', 400);
        }
    }

    public static function supprimer(int $id): void
    {
        $database = Flight::app()->get('db');
        $model = new CommandeModel();

        if ($model->supprimer($database, $id)) {
            Flight::response()->status(204);
        } else {
            Reponse::erreur('Commande introuvable', 404);
        }
    }
}