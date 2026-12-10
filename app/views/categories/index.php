<section class="page-heading">
    <div>
        <span class="eyebrow">Catalogue</span>
        <h1>Catégories</h1>
        <p><?= (int) $total ?> catégorie<?= $total === 1 ? '' : 's' ?> trouvée<?= $total === 1 ? '' : 's' ?>.</p>
    </div>
    <a class="btn btn-success" href="/categories/nouveau">Ajouter une catégorie</a>
</section>

<section class="dashboard-section">
    <form class="table-tools" method="get" action="/categories" data-loading data-loading-label="Recherche...">
        <div>
            <label class="visually-hidden" for="category-search">Rechercher une catégorie</label>
            <input class="form-control" id="category-search" name="q" type="search"
                value="<?= escape($search) ?>" placeholder="Nom de catégorie">
        </div>
        <button class="btn btn-success" type="submit">Rechercher</button>
        <?php if ($search !== ''): ?>
            <a class="btn btn-outline-secondary" href="/categories">Effacer</a>
        <?php endif; ?>
    </form>

    <?php if (!$categories): ?>
        <div class="alert alert-info" role="status">
            <?= $total === 0 ? 'Aucune catégorie ne correspond à cette recherche.' : 'Aucune catégorie sur cette page.' ?>
        </div>
    <?php else: ?>
        <div class="table-responsive table-card">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Catégorie</th>
                        <th scope="col">Services</th>
                        <th scope="col"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $item): ?>
                        <tr>
                            <td class="table-primary-value">
                                <a href="/categories/<?= (int) $item['id'] ?>"><?= escape($item['nom']) ?></a>
                            </td>
                            <td><?= (int) $item['nombre_produits'] ?></td>
                            <td><a class="btn btn-sm btn-outline-secondary" href="/categories/<?= (int) $item['id'] ?>">Ouvrir</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <?php if ($total > 0): ?>
        <nav class="d-flex justify-content-between align-items-center gap-3 mt-3" aria-label="Pagination des catégories">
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
