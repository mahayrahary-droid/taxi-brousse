<section class="page-heading">
    <div>
        <span class="eyebrow">Administration</span>
        <h1>Gestion des gestionnaires</h1>
        <p>Consultez les gestionnaires et créez de nouveaux comptes.</p>
    </div>
</section>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger" role="alert"><?= escape($error) ?></div>
<?php endif; ?>

<section class="dashboard-section">
    <div class="section-heading">
        <div>
            <h2>Créer un gestionnaire</h2>
            <p>Le nouveau compte reçoit automatiquement le rôle Gestionnaire.</p>
        </div>
    </div>

    <form method="post" action="/admin/gestionnaires" class="auth-form">
        <input type="hidden" name="csrf_token" value="<?= escape($csrfToken) ?>">

        <div class="mb-3">
            <label class="form-label" for="nom">Nom complet</label>
            <input
                class="form-control"
                id="nom"
                name="nom"
                type="text"
                maxlength="100"
                required
                autocomplete="name"
                value="<?= escape($data['name'] ?? '') ?>"
            >
        </div>

        <div class="mb-3">
            <label class="form-label" for="email">Adresse e-mail</label>
            <input
                class="form-control"
                id="email"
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

        <button class="btn btn-orange" type="submit">Créer le gestionnaire</button>
    </form>
</section>

<section class="dashboard-section">
    <div class="section-heading">
        <div>
            <h2>Comptes gestionnaires</h2>
            <p><?= count($data['managers'] ?? []) ?> gestionnaire(s) enregistré(s).</p>
        </div>
    </div>

    <div class="table-responsive table-card">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th scope="col">Nom</th>
                    <th scope="col">Adresse e-mail</th>
                    <th scope="col">Création</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($data['managers'] ?? [] as $manager): ?>
                    <tr>
                        <td class="table-primary-value"><?= escape($manager['nom']) ?></td>
                        <td><?= escape($manager['email']) ?></td>
                        <td><?= escape($manager['date_creation']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($data['managers'])): ?>
                    <tr>
                        <td colspan="3" class="table-empty">Aucun compte gestionnaire pour le moment.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
