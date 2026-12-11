<section class="page-heading">
    <div>
        <span class="eyebrow">Administration</span>
        <h1>Journal des changements</h1>
        <p><?= (int) $auditTotal ?> événement<?= (int) $auditTotal === 1 ? '' : 's' ?> enregistré<?= (int) $auditTotal === 1 ? '' : 's' ?>.</p>
    </div>
</section>

<section class="dashboard-section">
    <?php if (!$auditEntries): ?>
        <div class="alert alert-info" role="status">Aucun changement n'a encore été enregistré.</div>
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
