<section class="page-heading">
    <div>
        <span class="eyebrow">Fiche client</span>
        <h1><?= escape($client['nom']) ?></h1>
        <p>Client depuis le <?= escape($client['date_creation']) ?>.</p>
    </div>
    <a class="btn btn-outline-secondary" href="/clients">Retour à la liste</a>
</section>

<section class="dashboard-section">
    <div class="member-panel">
        <div class="member-avatar" aria-hidden="true"><?= escape(strtoupper(substr($client['nom'], 0, 1))) ?></div>
        <div>
            <span class="eyebrow">Coordonnées</span>
            <h2><?= escape($client['nom']) ?></h2>
            <p class="mb-1"><?= escape($client['telephone']) ?></p>
            <?php if ($client['email']): ?>
                <p class="mb-1"><?= escape($client['email']) ?></p>
            <?php endif; ?>
            <?php if ($client['adresse']): ?>
                <p class="mb-0"><?= escape($client['adresse']) ?></p>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="dashboard-section">
    <div class="section-heading">
        <div>
            <h2>Commandes</h2>
            <p><?= count($orders) ?> commande<?= count($orders) === 1 ? '' : 's' ?> associée<?= count($orders) === 1 ? '' : 's' ?> à ce client.</p>
        </div>
    </div>

    <?php if (!$orders): ?>
        <div class="alert alert-info" role="status">Ce client n'a pas encore de commande.</div>
    <?php else: ?>
        <div class="d-grid gap-3">
            <?php foreach ($orders as $order): ?>
                <article class="table-card p-3 p-md-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                        <div>
                            <h3 class="h5 mb-1">Commande #<?= (int) $order['id'] ?></h3>
                            <p class="text-secondary mb-0"><?= escape($order['date_commande']) ?></p>
                        </div>
                        <span class="table-role"><?= escape(ucfirst(str_replace('_', ' ', $order['statut']))) ?></span>
                    </div>
                    <?php if ($order['lignes']): ?>
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col">Service</th>
                                        <th scope="col">Quantité</th>
                                        <th scope="col">Prix unitaire</th>
                                        <th scope="col">Sous-total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($order['lignes'] as $line): ?>
                                        <tr>
                                            <td><?= escape($line['nom'] ?? 'Service indisponible') ?></td>
                                            <td><?= (int) $line['quantite'] ?></td>
                                            <td><?= number_format($line['prix_unitaire'], 0, ',', ' ') ?> Ar</td>
                                            <td><?= number_format($line['prix_unitaire'] * $line['quantite'], 0, ',', ' ') ?> Ar</td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-secondary mb-0">Cette commande ne contient pas encore de ligne.</p>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
