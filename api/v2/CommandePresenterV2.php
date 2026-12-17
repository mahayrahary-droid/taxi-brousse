<?php

class CommandePresenterV2
{
    public const DEVISE = 'MGA';

    public static function presenter(array $commande): array
    {
        $montant = $commande['montant'] ?? 0;
        if (is_array($montant)) {
            $montant = $montant['valeur'] ?? 0;
        }

        $dateCommande = $commande['date_commande'] ?? $commande['date_cmd'] ?? null;

        return [
            'id' => (int) $commande['id'],
            'client_id' => isset($commande['client_id']) ? (int) $commande['client_id'] : null,
            'montant' => [
                'valeur' => (int) $montant,
                'devise' => self::DEVISE,
            ],
            'statut' => (string) $commande['statut'],
            'date_commande' => $dateCommande,
            'date_limite_paiement' => $commande['date_limite_paiement'] ?? null,
            'client_nom' => $commande['client_nom'] ?? null,
            'client_email' => $commande['client_email'] ?? null,
            'paiement_id' => isset($commande['paiement_id']) ? (int) $commande['paiement_id'] : null,
            'date_paiement' => $commande['date_paiement'] ?? null,
        ];
    }
}
