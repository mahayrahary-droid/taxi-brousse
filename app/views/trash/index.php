<section class="page-heading">
    <div>
        <span class="eyebrow">Données archivées</span>
        <h1>Corbeille</h1>
        <p>Les fiches archivées restent conservées avec leur historique et peuvent être restaurées. Seul un administrateur peut supprimer définitivement une fiche sans données liées.</p>
    </div>
</section>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger" role="alert"><?= escape($error) ?></div>
<?php endif; ?>

<section class="dashboard-section">
    <div class="section-heading">
        <div>
            <h2>Clients archivés</h2>
            <p><?= count($trashedClients) ?> fiche<?= count($trashedClients) === 1 ? '' : 's' ?></p>
        </div>
    </div>
    <?php if (!$trashedClients): ?>
        <div class="alert alert-info" role="status">Aucune fiche client dans la corbeille.</div>
    <?php else: ?>
        <div class="table-responsive table-card">
            <table class="table align-middle mb-0">
                <thead>
                    <tr><th>Client</th><th>E-mail</th><th>Archivé le</th><th>Action</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($trashedClients as $client): ?>
                        <tr>
                            <td><?= escape($client['nom']) ?></td>
                            <td><?= escape($client['email'] ?? '') ?></td>
                            <td><?= escape($client['deleted_at']) ?></td>
                            <td>
                                <div class="d-flex flex-wrap gap-2">
                                    <form method="post" action="/corbeille/clients/<?= (int) $client['id'] ?>/restaurer"
                                        data-confirm="Restaurer cette fiche client ?" data-loading data-loading-label="Restauration...">
                                        <input type="hidden" name="csrf_token" value="<?= escape($csrfToken) ?>">
                                        <button class="btn btn-sm btn-outline-success" type="submit">Restaurer</button>
                                    </form>
                                    <?php if ($user['role'] === 'administrateur'): ?>
                                        <form method="post" action="/corbeille/clients/<?= (int) $client['id'] ?>/supprimer"
                                            data-confirm="Supprimer définitivement cette fiche client ? Cette action est irréversible." data-loading data-loading-label="Suppression...">
                                            <input type="hidden" name="csrf_token" value="<?= escape($csrfToken) ?>">
                                            <button class="btn btn-sm btn-outline-danger" type="submit">Supprimer définitivement</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="dashboard-section">
    <div class="section-heading">
        <div>
            <h2>Voyages archivés</h2>
            <p><?= count($trashedProducts) ?> voyage<?= count($trashedProducts) === 1 ? '' : 's' ?></p>
        </div>
    </div>
    <?php if (!$trashedProducts): ?>
        <div class="alert alert-info" role="status">Aucun voyage dans la corbeille.</div>
    <?php else: ?>
        <div class="table-responsive table-card">
            <table class="table align-middle mb-0">
                <thead>
                    <tr><th>Voyage</th><th>Départ</th><th>Archivé le</th><th>Action</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($trashedProducts as $product): ?>
                        <tr>
                            <td><?= escape($product['nom']) ?></td>
                            <td><?= escape($product['date_depart']) ?></td>
                            <td><?= escape($product['deleted_at']) ?></td>
                            <td>
                                <div class="d-flex flex-wrap gap-2">
                                    <form method="post" action="/corbeille/voyages/<?= (int) $product['id'] ?>/restaurer"
                                        data-confirm="Restaurer ce voyage ? Il restera désactivé."
                                        data-loading data-loading-label="Restauration...">
                                        <input type="hidden" name="csrf_token" value="<?= escape($csrfToken) ?>">
                                        <button class="btn btn-sm btn-outline-success" type="submit">Restaurer</button>
                                    </form>
                                    <?php if ($user['role'] === 'administrateur'): ?>
                                        <form method="post" action="/corbeille/voyages/<?= (int) $product['id'] ?>/supprimer"
                                            data-confirm="Supprimer définitivement ce voyage ? Cette action est irréversible." data-loading data-loading-label="Suppression...">
                                            <input type="hidden" name="csrf_token" value="<?= escape($csrfToken) ?>">
                                            <button class="btn btn-sm btn-outline-danger" type="submit">Supprimer définitivement</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
