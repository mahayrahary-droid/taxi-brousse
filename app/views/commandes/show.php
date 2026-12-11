<section class="page-heading">
    <div>
        <span class="eyebrow">Réservation</span>
        <h1>Commande #<?= (int) $order['id'] ?></h1>
        <p><?= escape($order['date_commande']) ?> · <?= escape($orderStatuses[$order['statut']] ?? $order['statut']) ?></p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-secondary" href="/commandes">Retour aux commandes</a>
        <?php if ($canEditOrder): ?>
            <a class="btn btn-success" href="/commandes/<?= (int) $order['id'] ?>/modifier">Modifier</a>
        <?php endif; ?>
    </div>
</section>

<section class="dashboard-section">
    <article class="table-card p-3 p-md-4">
        <div class="section-heading">
            <div>
                <h2>Client</h2>
                <p class="mb-0"><?= escape($order['client_nom'] ?? 'Client supprimé') ?>
                    <?php if (!empty($order['client_email'])): ?> · <?= escape($order['client_email']) ?><?php endif; ?>
                </p>
            </div>
            <div class="text-md-end">
                <span class="eyebrow">Total de la commande</span>
                <strong class="d-block fs-4"><?= number_format((int) $order['total'], 0, ',', ' ') ?> Ar</strong>
            </div>
        </div>

        <div class="alert <?= $isPaymentLate ? 'alert-warning' : ($payment ? 'alert-success' : 'alert-info') ?> mt-3 mb-0" role="status">
            <strong>Paiement : <?= escape($paymentStatus) ?></strong>
            <?php if ($payment): ?>
                <span> · Réglée en espèces le <?= escape($payment['date_paiement']) ?>.
                    <a class="btn btn-sm btn-success ms-2" href="/paiements/<?= (int) $payment['id'] ?>/recu">Consulter le reçu</a></span>
            <?php elseif ($order['date_limite_paiement'] !== null): ?>
                <span> · Montant intégral à régler avant le <?= escape($order['date_limite_paiement']) ?>.</span>
            <?php else: ?>
                <span> · Aucune échéance historique fiable n’est disponible pour cette commande.</span>
            <?php endif; ?>
        </div>

        <?php if (!$orderLines): ?>
            <div class="alert alert-info mt-3 mb-0" role="status">Cette commande ne contient aucune ligne.</div>
        <?php else: ?>
            <div class="table-responsive mt-3">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Service</th>
                            <th scope="col">Sièges réservés</th>
                            <th scope="col">Prix par siège</th>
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
                            <th scope="row" colspan="3" class="text-end">Total</th>
                            <th><?= number_format((int) $order['total'], 0, ',', ' ') ?> Ar</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        <?php endif; ?>
    </article>

    <?php if ($statusHistory): ?>
        <section class="mt-3" aria-labelledby="order-history-title">
            <h2 class="h5" id="order-history-title">Historique des statuts</h2>
            <div class="table-responsive table-card">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Date</th>
                            <th scope="col">Acteur</th>
                            <th scope="col">Changement</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($statusHistory as $entry): ?>
                            <?php $details = $entry['details'] ?? []; ?>
                            <tr>
                                <td><?= escape($entry['created_at']) ?></td>
                                <td><?= escape($entry['actor_name'] ?? 'Système') ?></td>
                                <td>
                                    <?= escape($orderStatuses[$details['from'] ?? ''] ?? ($details['from'] ?? '—')) ?>
                                    → <?= escape($orderStatuses[$details['to'] ?? ''] ?? ($details['to'] ?? '—')) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($canRecordPayment): ?>
        <p class="mt-3"><a class="btn btn-success" href="/commandes/<?= (int) $order['id'] ?>/paiement">Enregistrer le paiement en espèces</a></p>
    <?php endif; ?>

    <?php if ($canManageOrders && ($order['statut'] === 'en_attente' || $canCancelOrder)): ?>
        <section class="mt-3" aria-labelledby="order-status-title">
            <h2 class="h5" id="order-status-title">Mettre à jour le statut</h2>
            <?php if ($order['statut'] === 'annulee'): ?>
                <p class="text-secondary">Une commande annulée ne peut pas être réactivée.</p>
            <?php else: ?>
                <form method="post" action="/commandes/<?= (int) $order['id'] ?>/statut" class="d-flex flex-wrap gap-2"
                    data-confirm="Confirmer le changement de statut ?" data-loading data-loading-label="Mise à jour...">
                    <input type="hidden" name="csrf_token" value="<?= escape($csrfToken) ?>">
                    <?php if ($order['statut'] === 'en_attente'): ?>
                        <button class="btn btn-success" type="submit" name="statut" value="confirmee">Confirmer la commande</button>
                    <?php endif; ?>
                    <?php if ($canCancelOrder): ?>
                        <button class="btn btn-outline-danger" type="submit" name="statut" value="annulee">Annuler la commande impayée</button>
                    <?php endif; ?>
                </form>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</section>
