<?php

class Paiement
{
    public static function findByOrder(PDO $database, int $orderId): ?array
    {
        $statement = $database->prepare(
            'SELECT pa.id, pa.commande_id, pa.montant, pa.mode, pa.date_paiement,
                    pa.enregistre_par, u.nom AS agent_nom
             FROM paiements pa
             JOIN utilisateurs u ON u.id = pa.enregistre_par
             WHERE pa.commande_id = :order_id'
        );
        $statement->execute(['order_id' => $orderId]);
        $payment = $statement->fetch(PDO::FETCH_ASSOC);

        return $payment ?: null;
    }

    public static function register(PDO $database, int $orderId, int $userId): int
    {
        $database->exec('PRAGMA busy_timeout = 5000');
        $database->exec('BEGIN IMMEDIATE TRANSACTION');
        $transactionStarted = true;

        try {
            $orderStatement = $database->prepare(
                'SELECT co.statut, co.date_limite_paiement,
                        COALESCE(SUM(lc.quantite * lc.prix_unitaire), 0) AS total,
                        u.role AS agent_role
                 FROM commandes co
                 LEFT JOIN lignes_commande lc ON lc.commande_id = co.id
                 JOIN utilisateurs u ON u.id = :user_id
                 WHERE co.id = :order_id
                 GROUP BY co.id'
            );
            $orderStatement->execute(['order_id' => $orderId, 'user_id' => $userId]);
            $order = $orderStatement->fetch(PDO::FETCH_ASSOC);
            if (!$order) {
                throw new DomainException('Cette commande est introuvable.');
            }
            if (!in_array($order['agent_role'], ['administrateur', 'gestionnaire'], true)) {
                throw new DomainException('Seul le personnel autorisé peut enregistrer un paiement.');
            }
            if ($order['statut'] === 'annulee') {
                throw new DomainException('Une commande annulée ne peut pas être payée.');
            }
            if (
                $order['date_limite_paiement'] !== null
                && $order['date_limite_paiement'] < DateMetier::nowForDatabase()
            ) {
                throw new DomainException('Le délai de paiement est expiré. La commande doit être traitée par un gestionnaire.');
            }
            if ((int) $order['total'] <= 0) {
                throw new DomainException('Le montant de cette commande ne permet pas d’enregistrer un paiement.');
            }
            if (self::findByOrder($database, $orderId) !== null) {
                throw new DomainException('Cette commande possède déjà un paiement enregistré.');
            }

            $statement = $database->prepare(
                "INSERT INTO paiements (commande_id, montant, mode, date_paiement, enregistre_par)
                 VALUES (:order_id, :amount, 'especes', :paid_at, :user_id)"
            );
            $statement->execute([
                'order_id' => $orderId,
                'amount' => (int) $order['total'],
                'paid_at' => DateMetier::nowForDatabase(),
                'user_id' => $userId,
            ]);
            $paymentId = (int) $database->lastInsertId();
            $database->exec('COMMIT');
            $transactionStarted = false;

            return $paymentId;
        } catch (PDOException $exception) {
            if ($transactionStarted) {
                $database->exec('ROLLBACK');
            }
            if (str_contains($exception->getMessage(), 'UNIQUE constraint failed: paiements.commande_id')) {
                throw new DomainException('Cette commande possède déjà un paiement enregistré.');
            }
            throw $exception;
        } catch (Throwable $exception) {
            if ($transactionStarted) {
                $database->exec('ROLLBACK');
            }
            throw $exception;
        }
    }

    public static function receipt(PDO $database, int $paymentId): ?array
    {
        $statement = $database->prepare(
            'SELECT pa.id, pa.commande_id, pa.montant, pa.mode, pa.date_paiement,
                    u.nom AS agent_nom, co.client_id, c.nom AS client_nom, c.email AS client_email
             FROM paiements pa
             JOIN utilisateurs u ON u.id = pa.enregistre_par
             JOIN commandes co ON co.id = pa.commande_id
             LEFT JOIN clients c ON c.id = co.client_id
             WHERE pa.id = :id'
        );
        $statement->execute(['id' => $paymentId]);
        $payment = $statement->fetch(PDO::FETCH_ASSOC);
        if (!$payment) {
            return null;
        }

        $payment['lines'] = Commande::lines($database, (int) $payment['commande_id']);
        return $payment;
    }
}
