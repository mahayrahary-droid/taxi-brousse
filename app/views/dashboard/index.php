<section class="page-heading">
    <div>
        <span class="eyebrow">Votre espace</span>
        <h1>Bonjour, <?= escape($user['nom']) ?></h1>
        <p>
            <?php if ($user['role'] === 'utilisateur'): ?>
                Bienvenue dans votre espace personnel.
            <?php elseif ($user['role'] === 'gestionnaire'): ?>
                Voici le suivi de la coopérative.
            <?php else: ?>
                Voici la vue globale de la coopérative.
            <?php endif; ?>
        </p>
    </div>
    <span class="role-badge"><?= escape(ucfirst($user['role'])) ?></span>
</section>

<?php if ($dashboardError !== ''): ?>
    <section class="dashboard-state dashboard-state-error" role="alert">
        <h2>Tableau de bord indisponible</h2>
        <p><?= escape($dashboardError) ?></p>
        <a class="btn btn-emerald" href="/dashboard">Réessayer</a>
    </section>
<?php else: ?>
    <section class="dashboard-section" aria-labelledby="dashboard-stats-title">
        <div class="section-heading">
            <div>
                <h2 id="dashboard-stats-title">Clients enregistrés</h2>
                <p>Nombre de fiches clients actuellement enregistrées.</p>
            </div>
            <?php if ($user['role'] === 'administrateur'): ?>
                <a class="text-link" href="/admin/utilisateurs">
                    Gestion des comptes <span aria-hidden="true">→</span>
                </a>
            <?php endif; ?>
        </div>

        <div class="row g-3">
            <div class="col-12 col-sm-6 col-xl-4">
                <article class="stat-card stat-card-primary">
                    <span class="stat-label">Clients enregistrés</span>
                    <strong class="stat-value"><?= (int) $clientCount ?></strong>
                    <span class="stat-note">Fiches clients</span>
                </article>
            </div>
        </div>
    </section>

    <?php if ($user['role'] === 'administrateur'): ?>
        <section class="dashboard-section">
            <div class="section-heading">
                <div>
                    <h2>Comptes récents</h2>
                    <p>Les dix derniers comptes créés.</p>
                </div>
            </div>

            <div class="table-tools">
                <label class="visually-hidden" for="user-search">Rechercher un compte</label>
                <input class="form-control" id="user-search" type="search" placeholder="Rechercher un nom ou un e-mail" data-table-search>
                <label class="visually-hidden" for="user-role-filter">Filtrer par rôle</label>
                <select class="form-select" id="user-role-filter" data-table-role-filter>
                    <option value="">Tous les rôles</option>
                    <option value="administrateur">Administrateur</option>
                    <option value="gestionnaire">Gestionnaire</option>
                    <option value="utilisateur">Utilisateur</option>
                </select>
            </div>

            <div class="table-responsive table-card">
                <table class="table align-middle mb-0" data-user-table>
                    <thead>
                        <tr>
                            <th scope="col">Nom</th>
                            <th scope="col">Adresse e-mail</th>
                            <th scope="col">Rôle</th>
                            <th scope="col">Création</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($latestUsers as $account): ?>
                            <tr data-role="<?= escape($account['role']) ?>" data-search-values="<?= escape(strtolower($account['nom'] . ' ' . $account['email'])) ?>">
                                <td class="table-primary-value"><?= escape($account['nom']) ?></td>
                                <td><?= escape($account['email']) ?></td>
                                <td><span class="table-role"><?= escape(ucfirst($account['role'])) ?></span></td>
                                <td><?= escape($account['date_creation']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr data-table-empty <?= $latestUsers ? 'hidden' : '' ?>>
                            <td colspan="4" class="table-empty">
                                <?= $latestUsers ? 'Aucun compte ne correspond à la recherche.' : 'Aucun compte récent.' ?>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
<?php endif; ?>
