<section class="page-heading">
    <div>
        <span class="eyebrow">Votre espace</span>
        <h1>Bonjour, <?= escape($user['nom']) ?></h1>
        <p>Voici votre tableau de bord TaxiBrousse Manager.</p>
    </div>
    <span class="role-badge"><?= escape(ucfirst($user['role'])) ?></span>
</section>

<?php if ($user['role'] === 'administrateur'): ?>
    <section class="dashboard-section">
        <div class="section-heading">
            <div>
                <h2>Vue d’ensemble</h2>
                <p>Comptes enregistrés dans la coopérative.</p>
            </div>
            <a class="text-link" href="/admin">Espace administrateur <span aria-hidden="true">→</span></a>
        </div>

        <div class="row g-3">
            <div class="col-12 col-sm-6 col-xl-3">
                <article class="stat-card stat-card-primary">
                    <span class="stat-label">Total des comptes</span>
                    <strong class="stat-value"><?= array_sum($userCounts) ?></strong>
                    <span class="stat-note">Tous les rôles enregistrés</span>
                </article>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <article class="stat-card">
                    <span class="stat-label">Administrateurs</span>
                    <strong class="stat-value"><?= (int) $userCounts['administrateur'] ?></strong>
                    <span class="stat-note">Accès complet</span>
                </article>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <article class="stat-card">
                    <span class="stat-label">Gestionnaires</span>
                    <strong class="stat-value"><?= (int) $userCounts['gestionnaire'] ?></strong>
                    <span class="stat-note">Accès de gestion</span>
                </article>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <article class="stat-card">
                    <span class="stat-label">Utilisateurs</span>
                    <strong class="stat-value"><?= (int) $userCounts['utilisateur'] ?></strong>
                    <span class="stat-note">Comptes membres</span>
                </article>
            </div>
        </div>
    </section>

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
                        <td colspan="4" class="table-empty">Aucun compte ne correspond à la recherche.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
<?php else: ?>
    <section class="member-panel">
        <div class="member-avatar" aria-hidden="true"><?= escape(strtoupper(substr($user['nom'], 0, 1))) ?></div>
        <div>
            <span class="eyebrow">Compte connecté</span>
            <h2><?= escape($user['nom']) ?></h2>
            <p><?= escape($user['email']) ?></p>
        </div>
        <span class="role-badge"><?= escape(ucfirst($user['role'])) ?></span>
    </section>
<?php endif; ?>
