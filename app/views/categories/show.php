<section class="page-heading">
    <div>
        <span class="eyebrow">Catalogue</span>
        <h1><?= escape($category['nom']) ?></h1>
        <p><?= (int) $category['nombre_produits'] ?> service<?= (int) $category['nombre_produits'] === 1 ? '' : 's' ?> dans cette catégorie.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-secondary" href="/categories">Retour aux catégories</a>
        <a class="btn btn-success" href="/categories/<?= (int) $category['id'] ?>/modifier">Modifier</a>
    </div>
</section>

<section class="dashboard-section">
    <div class="section-heading">
        <div>
            <h2>Services de la catégorie</h2>
            <p>Les services doivent être déplacés ou supprimés avant de supprimer une catégorie.</p>
        </div>
        <a class="btn btn-outline-success" href="/produits/nouveau">Ajouter un service</a>
    </div>

    <?php if (!$categoryProducts): ?>
        <div class="alert alert-info" role="status">Cette catégorie ne contient aucun service.</div>
    <?php else: ?>
        <div class="table-responsive table-card">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Service</th>
                        <th scope="col">Prix</th>
                        <th scope="col">État</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categoryProducts as $item): ?>
                        <tr>
                            <td class="table-primary-value">
                                <?php if ($item['deleted_at'] !== null): ?>
                                    <?= escape($item['nom']) ?> <a class="table-role" href="/corbeille">Archivé</a>
                                <?php else: ?>
                                    <a href="/produits/<?= (int) $item['id'] ?>"><?= escape($item['nom']) ?></a>
                                <?php endif; ?>
                            </td>
                            <td><?= number_format((int) $item['prix'], 0, ',', ' ') ?> Ar</td>
                            <td><?= $item['deleted_at'] !== null ? 'Archivé' : ((int) $item['actif'] === 1 ? 'Actif' : 'Inactif') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <?php if ((int) $category['nombre_produits'] === 0): ?>
        <form class="mt-3" method="post" action="/categories/<?= (int) $category['id'] ?>/supprimer"
            data-confirm="Supprimer définitivement cette catégorie ?" data-loading data-loading-label="Suppression...">
            <input type="hidden" name="csrf_token" value="<?= escape($csrfToken) ?>">
            <button class="btn btn-outline-danger" type="submit">Supprimer la catégorie</button>
        </form>
    <?php else: ?>
        <p class="text-secondary mt-3 mb-0">La catégorie ne peut pas être supprimée tant qu'elle contient des services.</p>
    <?php endif; ?>
</section>
