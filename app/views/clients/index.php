<section class="page-heading">
    <div>
        <span class="eyebrow">Gestion de la clientèle</span>
        <h1>Clients</h1>
        <?php if ($isUserClientView): ?>
            <p>Consultez la fiche client associée à votre compte.</p>
        <?php else: ?>
            <p><?= (int) $totalClients ?> client<?= $totalClients === 1 ? '' : 's' ?> correspondant<?= $totalClients === 1 ? '' : 's' ?> aux critères.</p>
        <?php endif; ?>
    </div>
    <?php if ($canManageClients): ?>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-secondary" href="/corbeille">Corbeille</a>
            <a class="btn btn-success" href="/clients/nouveau">Ajouter un client</a>
        </div>
    <?php endif; ?>
</section>

<section class="dashboard-section">
    <?php if (!$isUserClientView): ?>
    <form class="table-tools" method="get" action="/clients" data-loading data-loading-label="Recherche...">
        <div>
            <label class="visually-hidden" for="client-search">Rechercher un client</label>
            <input class="form-control" id="client-search" name="q" type="search" value="<?= escape($search) ?>" placeholder="Nom, e-mail ou téléphone">
        </div>
        <div>
            <label class="visually-hidden" for="client-filter">Filtrer les clients</label>
            <select class="form-select" id="client-filter" name="filtre">
                <option value="">Tous les clients</option>
                <option value="avec_commandes" <?= $filter === 'avec_commandes' ? 'selected' : '' ?>>Avec commandes</option>
                <option value="sans_commandes" <?= $filter === 'sans_commandes' ? 'selected' : '' ?>>Sans commandes</option>
            </select>
        </div>
        <input type="hidden" name="tri" value="<?= escape($sort) ?>">
        <input type="hidden" name="ordre" value="<?= escape($direction) ?>">
        <button class="btn btn-success" type="submit">Rechercher</button>
        <?php if ($search !== '' || $filter !== ''): ?>
            <a class="btn btn-outline-secondary" href="/clients">Effacer</a>
        <?php endif; ?>
    </form>
    <?php endif; ?>

    <div class="table-responsive table-card">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th scope="col" aria-sort="<?= $sort === 'nom' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>">
                        <a href="<?= escape($sortLinks['nom']) ?>">Client</a>
                    </th>
                    <th scope="col" aria-sort="<?= $sort === 'email' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>">
                        <a href="<?= escape($sortLinks['email']) ?>">E-mail</a>
                    </th>
                    <th scope="col">Téléphone</th>
                    <th scope="col" aria-sort="<?= $sort === 'nombre_commandes' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>">
                        <a href="<?= escape($sortLinks['nombre_commandes']) ?>">Commandes</a>
                    </th>
                    <th scope="col" aria-sort="<?= $sort === 'date_creation' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>">
                        <a href="<?= escape($sortLinks['date_creation']) ?>">Inscription</a>
                    </th>
                    <?php if ($canManageClients || $isUserClientView): ?>
                        <th scope="col"><span class="visually-hidden">Actions</span></th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($clients as $item): ?>
                    <tr>
                        <td class="table-primary-value">
                            <a href="/clients/<?= (int) $item['id'] ?>"><?= escape($item['nom']) ?></a>
                        </td>
                        <td><?= escape($item['email'] ?? '') ?></td>
                        <td><?= escape($item['telephone'] ?? 'À renseigner') ?></td>
                        <td><?= (int) $item['nombre_commandes'] ?></td>
                        <td><?= escape($item['date_creation']) ?></td>
                        <?php if ($canManageClients || $isUserClientView): ?>
                            <td>
                                <a class="btn btn-sm btn-outline-secondary" href="/clients/<?= (int) $item['id'] ?>/modifier">Modifier</a>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$clients): ?>
                    <tr>
                        <td colspan="<?= $canManageClients || $isUserClientView ? 6 : 5 ?>" class="table-empty">
                            <?php if ($isUserClientView): ?>
                                Aucune fiche client n'est associée à votre compte. Contactez un gestionnaire.
                            <?php else: ?>
                                <?= $totalClients === 0 ? 'Aucun client ne correspond à ces critères.' : 'Aucun client sur cette page.' ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalClients > 0): ?>
        <nav class="d-flex justify-content-between align-items-center gap-3 mt-3" aria-label="Pagination des clients">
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
