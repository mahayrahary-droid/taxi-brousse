<section class="page-heading">
    <div>
        <span class="eyebrow">Paiement en espèces</span>
        <h1>Confirmer le paiement de la commande #<?= (int) $order['id'] ?></h1>
        <p>Vérifiez le montant et confirmez uniquement après réception réelle de l’argent.</p>
    </div>
    <a class="btn btn-outline-secondary" href="/commandes/<?= (int) $order['id'] ?>">Retour à la commande</a>
</section>

<section class="dashboard-section">
    <article class="table-card p-3 p-md-4">
        <h2 class="h5">Commande de <?= escape($order['client_nom'] ?? 'Client supprimé') ?></h2>
        <?php if ($order['date_limite_paiement'] !== null): ?>
            <p>Échéance : <?= escape($order['date_limite_paiement']) ?> (Indian/Antananarivo)</p>
        <?php endif; ?>
        <?php if (!$orderLines): ?>
            <div class="alert alert-warning" role="status">Cette commande ne contient aucune ligne payable.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th scope="col">Départ</th>
                            <th scope="col">Sièges</th>
                            <th scope="col">Prix unitaire historique</th>
                            <th scope="col">Sous-total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orderLines as $line): ?>
                            <tr>
                                <td><?= escape($line['produit_nom']) ?></td>
                                <td><?= $line['places'] !== null ? 'N° ' . escape(str_replace(',', ', ', $line['places'])) : (int) $line['quantite'] ?></td>
                                <td><?= number_format((int) $line['prix_unitaire'], 0, ',', ' ') ?> Ar</td>
                                <td><?= number_format((int) $line['prix_unitaire'] * (int) $line['quantite'], 0, ',', ' ') ?> Ar</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th scope="row" colspan="3" class="text-end">Montant intégral à recevoir</th>
                            <th><?= number_format((int) $order['total'], 0, ',', ' ') ?> Ar</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <p>Mode de paiement : espèces. Aucun acompte ni remboursement n’est enregistré.</p>
            <form method="post" action="/commandes/<?= (int) $order['id'] ?>/paiement"
                data-confirm="Confirmez-vous avoir reçu intégralement <?= number_format((int) $order['total'], 0, ',', ' ') ?> Ar en espèces ?"
                data-loading data-loading-label="Enregistrement du paiement...">
                <input type="hidden" name="csrf_token" value="<?= escape($csrfToken) ?>">
                <button class="btn btn-success" type="submit">J’ai reçu le montant intégral en espèces</button>
            </form>
        <?php endif; ?>
    </article>
</section>
