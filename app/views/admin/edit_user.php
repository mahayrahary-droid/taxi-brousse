<section class="page-heading">
    <div>
        <span class="eyebrow">Administration</span>
        <h1>Modifier un utilisateur</h1>
        <p>Modifiez le nom, l’adresse e-mail ou le rôle du compte</p>
    </div>
</section>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger" role="alert"><?= escape($error) ?></div>
<?php endif; ?>

<section class="dashboard-section">
    <form
        method="post"
        action="/admin/utilisateurs/<?= (int) $data['account']['id'] ?>"
        class="auth-form"
    >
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
                value="<?= escape($data['account']['nom']) ?>"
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
                value="<?= escape($data['account']['email']) ?>"
            >
        </div>

        <div class="mb-4">
            <label class="form-label" for="role">Rôle</label>
            <?php $currentRole = $data['account']['role'] ?? 'utilisateur'; ?>
            <select class="form-select" id="role" name="role">
                <?php foreach (Utilisateur::roles() as $role): ?>
                    <option value="<?= escape($role) ?>" <?= $role === $currentRole ? 'selected' : '' ?>>
                        <?= escape(Utilisateur::roleLabel($role)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="form-text">Le changement de rôle est journalisé. Une promotion conserve la fiche client existante.</div>
        </div>

        <button class="btn btn-orange" type="submit">Enregistrer les modifications</button>
        <a class="btn btn-outline-secondary" href="/admin/utilisateurs">Retour à la liste</a>
    </form>
</section>
