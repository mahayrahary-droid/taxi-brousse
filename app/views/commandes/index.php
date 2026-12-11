<section class="page-heading">
    <div>
        <span class="eyebrow">Réservations</span>
        <h1><?= $canManageOrders ? 'Réservations' : 'Mes réservations' ?></h1>
        <p><?= (int) $total ?> réservation<?= $total === 1 ? '' : 's' ?> correspondant<?= $total === 1 ? '' : 's' ?> aux critères.</p>
    </div>
    <a class="btn btn-success" href="/commandes/nouveau">Nouvelle réservation</a>
</section>

<section class="dashboard-section">
    <form class="table-tools" method="get" action="/commandes" data-loading data-loading-label="Recherche...">
        <div>
            <label class="visually-hidden" for="order-search">Rechercher une réservation</label>
            <input class="form-control" id="order-search" name="q" type="search" value="<?= escape($search) ?>"
                placeholder="N° de commande, client ou service">
        </div>
        <div>
            <label class="visually-hidden" for="order-status">Statut</label>
            <select class="form-select" id="order-status" name="statut">
                <option value="">Tous les statuts</option>
                <?php foreach ($orderStatuses as $statusValue => $label): ?>
                    <option value="<?= escape($statusValue) ?>" <?= $filter === $statusValue ? 'selected' : '' ?>><?= escape($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="visually-hidden" for="order-payment">Paiement</label>
            <select class="form-select" id="order-payment" name="paiement">
                <option value="">Tous les paiements</option>
                <option value="payee" <?= $paymentFilter === 'payee' ? 'selected' : '' ?>>Payées</option>
                <option value="impayee" <?= $paymentFilter === 'impayee' ? 'selected' : '' ?>>Impayées</option>
                <option value="en_retard" <?= $paymentFilter === 'en_retard' ? 'selected' : '' ?>>Impayées en retard</option>
            </select>
        </div>
        <div>
            <label class="visually-hidden" for="order-date-from">À partir du</label>
            <input class="form-control" id="order-date-from" name="du" type="date" value="<?= escape($dateFrom) ?>" aria-label="Date de début">
        </div>
        <div>
            <label class="visually-hidden" for="order-date-to">Jusqu'au</label>
            <input class="form-control" id="order-date-to" name="au" type="date" value="<?= escape($dateTo) ?>" aria-label="Date de fin">
        </div>
        <input type="hidden" name="tri" value="<?= escape($sort) ?>">
        <input type="hidden" name="ordre" value="<?= escape($direction) ?>">
        <button class="btn btn-success" type="submit">Filtrer</button>
        <?php if ($search !== '' || $filter !== '' || $paymentFilter !== '' || $dateFrom !== '' || $dateTo !== ''): ?>
            <a class="btn btn-outline-secondary" href="/commandes">Effacer</a>
        <?php endif; ?>
    </form>

    <?php if (!$orders): ?>
        <div class="alert alert-info" role="status">
            <?= $total === 0 ? 'Aucune réservation ne correspond à ces critères.' : 'Aucune réservation sur cette page.' ?>
        </div>
    <?php else: ?>
        <div class="table-responsive table-card">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">N°</th>
                        <?php if ($canManageOrders): ?>
                            <th scope="col" aria-sort="<?= $sort === 'client' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= escape($sortLinks['client']) ?>">Client</a></th>
                        <?php endif; ?>
                        <th scope="col" aria-sort="<?= $sort === 'date_commande' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= escape($sortLinks['date_commande']) ?>">Date</a></th>
                        <th scope="col" aria-sort="<?= $sort === 'statut' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= escape($sortLinks['statut']) ?>">Statut</a></th>
                        <th scope="col">Paiement</th>
                        <th scope="col">Lignes</th>
                        <th scope="col" aria-sort="<?= $sort === 'total' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= escape($sortLinks['total']) ?>">Total</a></th>
                        <th scope="col"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $item): ?>
                        <tr>
                            <td class="table-primary-value"><a href="/commandes/<?= (int) $item['id'] ?>">#<?= (int) $item['id'] ?></a></td>
                            <?php if ($canManageOrders): ?><td><?= escape($item['client_nom'] ?? 'Client supprimé') ?></td><?php endif; ?>
                            <td><?= escape($item['date_commande']) ?></td>
                            <td><?= escape($orderStatuses[$item['statut']] ?? $item['statut']) ?></td>
                            <?php
                                $itemPaid = $item['paiement_id'] !== null;
                                $itemLate = !$itemPaid
                                    && $item['statut'] !== 'annulee'
                                    && $item['date_limite_paiement'] !== null
                                    && $item['date_limite_paiement'] < DateMetier::nowForDatabase();
                            ?>
                            <td><?= $itemPaid ? 'Payée' : ($itemLate ? 'En retard' : 'Impayée') ?></td>
                            <td><?= (int) $item['nombre_lignes'] ?></td>
                            <td><?= number_format((int) $item['total'], 0, ',', ' ') ?> Ar</td>
                            <td><a class="btn btn-sm btn-outline-secondary" href="/commandes/<?= (int) $item['id'] ?>">Voir</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <?php if ($total > 0): ?>
        <nav class="d-flex justify-content-between align-items-center gap-3 mt-3" aria-label="Pagination des commandes">
            <span class="text-secondary">Page <?= (int) $page ?> sur <?= (int) $totalPages ?></span>
            <div class="d-flex gap-2">
                <?php if ($previousUrl !== null): ?>
                    <a class="btn btn-outline-secondary" href="<?= escape($previousUrl) ?>" rel="prev">Précédent</a>
                <?php endif; ?>
                <?php if ($nextUrl !== null): ?>
                    <a class="btn btn-outline-secondary" href="<?= escape($nextUrl) ?>" rel="next">Suivant</a>
                <?php endif; ?>
            </div>
        </nav>
    <?php endif; ?>
</section>
