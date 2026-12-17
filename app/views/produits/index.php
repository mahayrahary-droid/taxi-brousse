<section class="page-heading">
    <div>
        <span class="eyebrow">Départs programmés</span>
        <h1>Voyages</h1>
        <p><?= (int) $total ?> voyage<?= $total === 1 ? '' : 's' ?> correspondant<?= $total === 1 ? '' : 's' ?> aux critères.</p>
    </div>
    <?php if ($canManageCatalog): ?>
        <a class="btn btn-success" href="/produits/nouveau">Ajouter un voyage</a>
    <?php endif; ?>
</section>

<section class="dashboard-section">
    <form class="table-tools" method="get" action="/produits" data-loading data-loading-label="Recherche...">
        <div>
            <label class="visually-hidden" for="product-search">Rechercher un voyage</label>
            <input class="form-control" id="product-search" name="q" type="search"
                value="<?= escape($search) ?>" placeholder="Nom, description ou catégorie">
        </div>
        <div>
            <label class="visually-hidden" for="product-category">Catégorie</label>
            <select class="form-select" id="product-category" name="categorie">
                <option value="">Toutes les catégories</option>
                <?php foreach ($categories as $item): ?>
                    <option value="<?= (int) $item['id'] ?>" <?= (int) $selectedCategoryId === (int) $item['id'] ? 'selected' : '' ?>>
                        <?= escape($item['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php if ($canManageCatalog): ?>
            <div>
                <label class="visually-hidden" for="product-status">État du service</label>
                <select class="form-select" id="product-status" name="etat">
                    <option value="">Tous les états</option>
                    <option value="actif" <?= $productStatus === 'actif' ? 'selected' : '' ?>>Actifs</option>
                    <option value="inactif" <?= $productStatus === 'inactif' ? 'selected' : '' ?>>Inactifs</option>
                </select>
            </div>
        <?php endif; ?>
        <input type="hidden" name="tri" value="<?= escape($sort) ?>">
        <input type="hidden" name="ordre" value="<?= escape($direction) ?>">
        <input type="hidden" name="stock" value="<?= escape($stockFilter) ?>">
        <button class="btn btn-success" type="submit">Filtrer</button>
        <?php if ($search !== '' || $selectedCategoryId !== null || $productStatus !== '' || $stockFilter !== ''): ?>
            <a class="btn btn-outline-secondary" href="/produits">Effacer</a>
        <?php endif; ?>
    </form>

    <?php if ($stockFilter === 'bas'): ?>
        <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2" role="status">
            <span><strong>Filtre actif : stock bas.</strong> Seuls les voyages actifs dont les places restantes représentent moins de 25 % de la capacité sont affichés.</span>
            <a class="btn btn-sm btn-outline-secondary" href="/produits">Retirer le filtre</a>
        </div>
    <?php endif; ?>

    <?php if (!$products): ?>
        <div class="alert alert-info" role="status">
            <?= $total === 0 ? 'Aucun voyage ne correspond à ces critères.' : 'Aucun voyage sur cette page.' ?>
        </div>
    <?php else: ?>
        <div class="table-responsive table-card">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col" aria-sort="<?= $sort === 'nom' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= escape($sortLinks['nom']) ?>">Voyage</a></th>
                        <th scope="col" aria-sort="<?= $sort === 'categorie' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= escape($sortLinks['categorie']) ?>">Catégorie</a></th>
                        <th scope="col">Départ</th>
                        <th scope="col" aria-sort="<?= $sort === 'prix' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= escape($sortLinks['prix']) ?>">Prix</a></th>
                        <th scope="col">Places disponibles</th>
                        <th scope="col"><span class="visually-hidden">Actions</span></th>
                        <?php if ($canManageCatalog): ?>
                            <th scope="col" aria-sort="<?= $sort === 'actif' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a href="<?= escape($sortLinks['actif']) ?>">État</a></th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $item): ?>
                        <tr>
                            <td class="table-primary-value"><a href="/produits/<?= (int) $item['id'] ?>"><?= escape($item['nom']) ?></a></td>
                            <td><?= escape($item['categorie_nom']) ?></td>
                            <td><?= $item['date_depart'] !== '' ? escape(date('d/m/Y H:i', strtotime($item['date_depart']))) : 'À définir' ?></td>
                            <td><?= number_format((int) $item['prix'], 0, ',', ' ') ?> Ar</td>
                            <td><?= (int) $item['places_disponibles'] ?> / <?= (int) $item['places_totales'] ?></td>
                            <td><a class="btn btn-sm btn-outline-secondary" href="/produits/<?= (int) $item['id'] ?>">Voir</a></td>
                            <?php if ($canManageCatalog): ?>
                                <td><?= (int) $item['actif'] === 1 ? 'Actif' : 'Inactif' ?></td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <?php if ($total > 0): ?>
        <nav class="d-flex justify-content-between align-items-center gap-3 mt-3" aria-label="Pagination des services">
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
