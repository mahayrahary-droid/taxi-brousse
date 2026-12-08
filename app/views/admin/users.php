<section class="page-heading">
    <div>
        <span class="eyebrow">Administration</span>
        <h1>Gestion des utilisateurs</h1>
        <p>Recherchez les comptes utilisateurs et créez-en de nouveaux</p>
    </div>
</section>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger" role="alert"><?= escape($error) ?></div>
<?php endif; ?>

<section class="dashboard-section">
    <div class="section-heading">
        <div>
            <h2>Créer un utilisateur</h2>
        </div>
    </div>

    <form method="post" action="/admin/utilisateurs" class="auth-form">
        <input type="hidden" name="csrf_token" value="<?= escape($csrfToken) ?>">
        <input type="hidden" name="q" value="<?= escape($data['search'] ?? '') ?>">

        <div class="mb-3">
            <label class="form-label" for="nouveau-nom">Nom complet</label>
            <input
                class="form-control"
                id="nouveau-nom"
                name="nom"
                type="text"
                maxlength="100"
                required
                autocomplete="name"
                value="<?= escape($data['name'] ?? '') ?>"
            >
        </div>

        <div class="mb-3">
            <label class="form-label" for="nouveau-email">Adresse e-mail</label>
            <input
                class="form-control"
                id="nouveau-email"
                name="email"
                type="email"
                required
                autocomplete="email"
                value="<?= escape($data['email'] ?? '') ?>"
            >
        </div>

        <div class="mb-3">
            <label class="form-label" for="mot_de_passe">Mot de passe temporaire</label>
            <input
                class="form-control"
                id="mot_de_passe"
                name="mot_de_passe"
                type="password"
                minlength="8"
                required
                autocomplete="new-password"
            >
        </div>

        <div class="mb-4">
            <label class="form-label" for="confirmation">Confirmer le mot de passe</label>
            <input
                class="form-control"
                id="confirmation"
                name="confirmation"
                type="password"
                minlength="8"
                required
                autocomplete="new-password"
            >
        </div>

        <button class="btn btn-orange" type="submit">Créer l’utilisateur</button>
    </form>
</section>

<section class="dashboard-section">
    <div class="section-heading">
        <div>
            <h2>Comptes utilisateurs</h2>
            <p><?= count($data['users'] ?? []) ?> compte(s) affiché(s).</p>
        </div>
    </div>

    <form method="get" action="/admin/utilisateurs" class="table-tools">
        <label class="visually-hidden" for="user-search">Rechercher un nom ou une adresse e-mail</label>
        <input
            class="form-control"
            id="user-search"
            name="q"
            type="search"
            value="<?= escape($data['search'] ?? '') ?>"
            placeholder="Nom ou adresse e-mail"
        >
        <button class="btn btn-emerald" type="submit">Rechercher</button>
        <?php if (($data['search'] ?? '') !== ''): ?>
            <a class="btn btn-outline-secondary" href="/admin/utilisateurs">Effacer</a>
        <?php endif; ?>
    </form>

    <div class="table-responsive table-card">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th scope="col">Nom</th>
                    <th scope="col">Adresse e-mail</th>
                    <th scope="col">Création</th>
                    <th scope="col">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($data['users'] ?? [] as $account): ?>
                    <tr>
                        <td class="table-primary-value"><?= escape($account['nom']) ?></td>
                        <td><?= escape($account['email']) ?></td>
                        <td><?= escape($account['date_creation']) ?></td>
                        <td><a class="text-link" href="/admin/utilisateurs/<?= (int) $account['id'] ?>">Modifier</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($data['users'])): ?>
                    <tr>
                        <td colspan="4" class="table-empty">Aucun compte utilisateur ne correspond à la recherche.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
