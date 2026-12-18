<?php

class CommandeControllerV2
{
    private const LIMITE_PAR_DEFAUT = 10;
    private const LIMITE_MAX = 100;

    public static function lister(): void
    {
        $champs = [];
        $page = 1;
        if (array_key_exists('page', $_GET) && $_GET['page'] !== '') {
            $pageBrut = $_GET['page'];
            if (!is_string($pageBrut) || preg_match('/^[1-9][0-9]*$/', $pageBrut) !== 1) {
                $champs['page'] = 'entier positif attendu';
            } else {
                $page = (int) $pageBrut;
            }
        }

        $limite = self::LIMITE_PAR_DEFAUT;
        if (array_key_exists('limite', $_GET) && $_GET['limite'] !== '') {
            $limiteBrute = $_GET['limite'];
            if (!is_string($limiteBrute) || preg_match('/^[1-9][0-9]*$/', $limiteBrute) !== 1) {
                $champs['limite'] = 'entier positif attendu';
            } elseif ((int) $limiteBrute > self::LIMITE_MAX) {
                $champs['limite'] = 'valeur maximale ' . self::LIMITE_MAX . ' attendue';
            } else {
                $limite = (int) $limiteBrute;
            }
        }

        $statut = null;
        if (array_key_exists('statut', $_GET) && $_GET['statut'] !== '') {
            if (!is_string($_GET['statut'])) {
                $champs['statut'] = 'chaîne attendue';
            } else {
                $statut = $_GET['statut'];
            }
        }

        if ($champs === [] && $page > intdiv(PHP_INT_MAX, max(1, $limite))) {
            $champs['page'] = 'valeur trop grande';
        }

        if ($champs !== []) {
            Reponse::erreurValidationV2($champs);
            return;
        }

        try {
            $database = Flight::app()->get('db');
            $decalage = ($page - 1) * $limite;
            $liste = Commande::lister($database, $statut, $limite, $decalage);
            $montants = Commande::montants($database, array_column($liste, 'id'));
            $data = array_map(
                static function (array $commande) use ($montants): array {
                    $commande['montant'] = $montants[(int) $commande['id']] ?? 0;
                    return CommandePresenterV2::presenter($commande);
                },
                $liste
            );
            $total = Commande::compter($database, $statut);

            Reponse::ok([
                'data' => $data,
                'meta' => [
                    'page' => $page,
                    'limite' => $limite,
                    'total' => $total,
                ],
            ]);
        } catch (Throwable $exception) {
            self::erreurServeur();
        }
    }

    public static function lire($id): void
    {
        $orderId = self::parseId($id);
        if ($orderId === null) {
            self::introuvable();
            return;
        }

        try {
            $database = Flight::app()->get('db');
            $order = Commande::trouver($database, $orderId);
            if ($order === null) {
                self::introuvable();
                return;
            }

            $order['montant'] = Commande::montant($database, $orderId);
            Reponse::ok(['data' => CommandePresenterV2::presenter($order)]);
        } catch (Throwable $exception) {
            self::erreurServeur();
        }
    }

    public static function creer(): void
    {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreurValidationV2([], 'Corps JSON invalide');
            return;
        }
        $data = self::normaliserDonnees($data);

        $erreurs = Commande::valider($data);
        if ($erreurs !== []) {
            Reponse::erreurValidationV2($erreurs);
            return;
        }

        try {
            $database = Flight::app()->get('db');
            if (Client::findById($database, (int) $data['client_id']) === null) {
                Reponse::erreurValidationV2(['client_id' => 'client introuvable']);
                return;
            }

            $orderId = Commande::creer($database, $data);
            $order = Commande::trouver($database, $orderId);
            if ($order === null) {
                self::erreurServeur();
                return;
            }
            $order['montant'] = Commande::montant($database, $orderId);

            Flight::response()->header('Location', "/api/v2/commandes/$orderId");
            Reponse::ok(['data' => CommandePresenterV2::presenter($order)], 201);
        } catch (InvalidArgumentException | DomainException $exception) {
            Reponse::erreurValidationV2([], $exception->getMessage());
        } catch (Throwable $exception) {
            self::erreurServeur();
        }
    }

    public static function modifier($id): void
    {
        $orderId = self::parseId($id);
        if ($orderId === null) {
            self::introuvable();
            return;
        }

        try {
            $database = Flight::app()->get('db');
            $order = Commande::trouver($database, $orderId);
            if ($order === null) {
                self::introuvable();
                return;
            }

            $data = json_decode(Flight::request()->getBody(), true);
            if (!is_array($data)) {
                Reponse::erreurValidationV2([], 'Corps JSON invalide');
                return;
            }
            $data = self::normaliserDonnees($data);

            $erreurs = Commande::valider($data, true);
            if ($erreurs !== []) {
                Reponse::erreurValidationV2($erreurs);
                return;
            }

            if (
                array_key_exists('client_id', $data)
                && Client::findById($database, (int) $data['client_id']) === null
            ) {
                Reponse::erreurValidationV2(['client_id' => 'client introuvable']);
                return;
            }

            if (!Commande::modifier($database, $orderId, $data)) {
                Reponse::erreurValidationV2([], 'Aucune modification effectuée.');
                return;
            }

            $modifiee = Commande::trouver($database, $orderId);
            if ($modifiee === null) {
                self::erreurServeur();
                return;
            }
            $modifiee['montant'] = Commande::montant($database, $orderId);
            Reponse::ok(['data' => CommandePresenterV2::presenter($modifiee)]);
        } catch (Throwable $exception) {
            self::erreurServeur();
        }
    }

    public static function supprimer($id): void
    {
        $orderId = self::parseId($id);
        if ($orderId === null) {
            self::introuvable();
            return;
        }

        try {
            $database = Flight::app()->get('db');
            if (Commande::trouver($database, $orderId) === null) {
                self::introuvable();
                return;
            }

            if (!Commande::supprimer($database, $orderId)) {
                self::introuvable();
                return;
            }
        } catch (Throwable $exception) {
            Reponse::erreurV2('CONFLIT', 'Suppression impossible.', 409);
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

    private static function normaliserDonnees(array $data): array
    {
        if (!array_key_exists('date_commande', $data) && array_key_exists('date_cmd', $data)) {
            $data['date_commande'] = $data['date_cmd'];
        }
        unset($data['date_cmd']);

        return $data;
    }

    private static function introuvable(): void
    {
        Reponse::erreurV2('INTROUVABLE', 'Commande introuvable', 404);
    }

    private static function erreurServeur(): void
    {
        Reponse::erreurV2('ERREUR_SERVEUR', 'Erreur serveur interne.', 500);
    }
}
