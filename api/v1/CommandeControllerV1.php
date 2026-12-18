<?php

class CommandeControllerV1
{
    public static function lister(): void
    {
        $database = Flight::app()->get('db');
        $liste = array_map(
            [CommandePresenterV1::class, 'presenter'],
            Commande::lister($database)
        );

        Reponse::ok($liste);
    }

    public static function lire($id): void
    {
        $orderId = self::parseId($id);
        if ($orderId === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        $database = Flight::app()->get('db');
        $order = Commande::trouver($database, $orderId);
        if ($order === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        Reponse::ok(CommandePresenterV1::presenter($order));
    }

    public static function creer(): void
    {
        $database = Flight::app()->get('db');
        $data = json_decode(Flight::request()->getBody(), true);

        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }

        $erreurs = Commande::valider($data);
        if ($erreurs) {
            self::erreurValidation($erreurs);
            return;
        }

        if (Client::findById($database, (int) $data['client_id']) === null) {
            Reponse::erreur('client_id : client introuvable', 400);
            return;
        }

        try {
            $orderId = Commande::creer($database, $data);
        } catch (Throwable $exception) {
            Reponse::erreur('Création impossible : ' . $exception->getMessage(), 400);
            return;
        }

        Flight::response()->header('Location', "/api/v1/commandes/$orderId");
        Reponse::ok(['id' => $orderId], 201);
    }

    public static function modifier($id): void
    {
        $orderId = self::parseId($id);
        if ($orderId === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        $database = Flight::app()->get('db');
        $order = Commande::trouver($database, $orderId);
        if ($order === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }

        $erreurs = Commande::valider($data, true);
        if ($erreurs) {
            self::erreurValidation($erreurs);
            return;
        }

        if (
            array_key_exists('client_id', $data)
            && Client::findById($database, (int) $data['client_id']) === null
        ) {
            Reponse::erreur('client_id : client introuvable', 400);
            return;
        }

        if (!Commande::modifier($database, $orderId, $data)) {
            Reponse::erreur('Aucune modification effectuée', 400);
            return;
        }

        $modifiee = Commande::trouver($database, $orderId);
        if ($modifiee === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        Reponse::ok(CommandePresenterV1::presenter($modifiee));
    }

    public static function supprimer($id): void
    {
        $orderId = self::parseId($id);
        if ($orderId === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        $database = Flight::app()->get('db');
        if (Commande::trouver($database, $orderId) === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        try {
            if (!Commande::supprimer($database, $orderId)) {
                Reponse::erreur('Commande introuvable', 404);
                return;
            }
        } catch (Throwable $exception) {
            Reponse::erreur('Suppression impossible : ' . $exception->getMessage(), 409);
            return;
        }

        Flight::response()->status(204);
    }

    private static function parseId($id): ?int
    {
        if (!is_string($id) && !is_int($id)) {
            return null;
        }

        $orderId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $orderId === false ? null : (int) $orderId;
    }

    private static function erreurValidation(array $erreurs): void
    {
        $champ = array_key_first($erreurs);
        Reponse::erreur($champ . ' : ' . $erreurs[$champ], 400);
    }
}
