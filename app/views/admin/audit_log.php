<section class="page-heading">
    <div>
        <span class="eyebrow">Administration</span>
        <h1>Journal des changements</h1>
        <p><?= (int) $auditTotal ?> événement<?= (int) $auditTotal === 1 ? '' : 's' ?> enregistré<?= (int) $auditTotal === 1 ? '' : 's' ?>.</p>
    </div>
</section>

<section class="dashboard-section">
    <form method="get" action="/admin/journal" class="table-card p-3 p-md-4 mb-3">
        <div class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label" for="filter-action">Action</label>
                <select class="form-select" id="filter-action" name="action">
                    <option value="">Toutes les actions</option>
                    <?php foreach ($auditActions as $action): ?>
                        <option value="<?= escape($action) ?>" <?= $action === $auditActionFilter ? 'selected' : '' ?>>
                            <?= escape($action) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="filter-actor">Utilisateur</label>
                <select class="form-select" id="filter-actor" name="utilisateur">
                    <option value="">Tous les acteurs</option>
                    <?php foreach ($auditActors as $actor): ?>
                        <option value="<?= (int) $actor['id'] ?>" <?= (string) $actor['id'] === $auditActorFilter ? 'selected' : '' ?>>
                            <?= escape($actor['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="filter-date">Date</label>
                <input class="form-control" id="filter-date" name="date" type="date" value="<?= escape($auditDateFilter) ?>">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button class="btn btn-emerald w-100" type="submit">Filtrer</button>
                <a class="btn btn-outline-secondary" href="/admin/journal">Réinitialiser</a>
            </div>
        </div>
    </form>

    <?php if (!$auditEntries): ?>
        <div class="alert alert-info" role="status">
            <?= $auditActionFilter !== '' || $auditActorFilter !== '' || $auditDateFilter !== ''
                ? 'Aucun événement ne correspond aux filtres sélectionnés.'
                : 'Aucun changement n’a encore été enregistré.' ?>
        </div>
    <?php else: ?>
        <div class="table-responsive table-card">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Date</th>
                        <th scope="col">Acteur</th>
                        <th scope="col">Action</th>
                        <th scope="col">Élément</th>
                        <th scope="col">Détails</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($auditEntries as $entry): ?>
                        <tr>
                            <td><?= escape($entry['created_at']) ?></td>
                            <td><?= escape($entry['actor_name'] ?? 'Compte supprimé') ?></td>
                            <td><code><?= escape($entry['action']) ?></code></td>
                            <td><?= escape($entry['entity_type']) ?><?= $entry['entity_id'] === null ? '' : ' #' . (int) $entry['entity_id'] ?></td>
                            <td>
                                <?php if ($entry['details']): ?>
                                    <code><?= escape(json_encode($entry['details'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></code>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ((int) $totalPages > 1): ?>
            <nav class="d-flex justify-content-between align-items-center gap-3 mt-3" aria-label="Pagination du journal">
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
    <?php endif; ?>
</section>
