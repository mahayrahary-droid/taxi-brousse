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
