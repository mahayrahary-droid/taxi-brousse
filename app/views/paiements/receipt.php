<section class="page-heading">
    <div>
        <span class="eyebrow">Paiement reçu</span>
        <h1>Reçu n° <?= (int) $receipt['id'] ?></h1>
        <p>Commande #<?= (int) $receipt['commande_id'] ?> · <?= escape($receipt['date_paiement']) ?></p>
    </div>
    <div class="d-flex gap-2">
        <a class="btn btn-outline-secondary" href="/commandes/<?= (int) $receipt['commande_id'] ?>">Retour à la commande</a>
        <button class="btn btn-success" type="button" onclick="window.print()">Imprimer</button>
    </div>
</section>

<section class="dashboard-section">
    <article class="table-card p-3 p-md-4 payment-receipt">
        <h2>TaxiBrousse Manager</h2>
        <p>Reçu de paiement en espèces n° <?= (int) $receipt['id'] ?></p>
        <dl class="row">
            <dt class="col-sm-4">Client</dt>
            <dd class="col-sm-8"><?= escape($receipt['client_nom'] ?? 'Client supprimé') ?></dd>
            <?php if (!empty($receipt['client_email'])): ?>
                <dt class="col-sm-4">E-mail</dt><dd class="col-sm-8"><?= escape($receipt['client_email']) ?></dd>
            <?php endif; ?>
            <dt class="col-sm-4">Commande</dt><dd class="col-sm-8">#<?= (int) $receipt['commande_id'] ?></dd>
            <dt class="col-sm-4">Reçu le</dt><dd class="col-sm-8"><?= escape($receipt['date_paiement']) ?> (Indian/Antananarivo)</dd>
            <dt class="col-sm-4">Mode</dt><dd class="col-sm-8">Espèces</dd>
            <dt class="col-sm-4">Enregistré par</dt><dd class="col-sm-8"><?= escape($receipt['agent_nom']) ?></dd>
        </dl>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th scope="col">Départ</th><th scope="col">Sièges</th><th scope="col">Montant</th></tr></thead>
                <tbody>
                    <?php foreach ($receipt['lines'] as $line): ?>
                        <tr>
                            <td><?= escape($line['produit_nom']) ?></td>
                            <td><?= $line['places'] !== null ? 'N° ' . escape(str_replace(',', ', ', $line['places'])) : (int) $line['quantite'] ?></td>
                            <td><?= number_format((int) $line['prix_unitaire'] * (int) $line['quantite'], 0, ',', ' ') ?> Ar</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot><tr><th scope="row" colspan="2">Total reçu</th><th><?= number_format((int) $receipt['montant'], 0, ',', ' ') ?> Ar</th></tr></tfoot>
            </table>
        </div>
        <p class="mb-0">Ce reçu confirme la réception effective du montant intégral en espèces.</p>
    </article>
</section>
