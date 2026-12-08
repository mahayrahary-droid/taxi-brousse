<section class="page-heading">
    <div>
        <span class="eyebrow">Gestion de la clientèle</span>
        <h1><?= escape($pageTitle) ?></h1>
        <?php if ($isOwnClientProfile): ?>
            <p>Vous pouvez modifier uniquement votre fiche. Renseignez le téléphone pour la compléter.</p>
        <?php else: ?>
            <p>Les champs marqués d'un astérisque sont obligatoires.</p>
        <?php endif; ?>
    </div>
    <a class="btn btn-outline-secondary" href="<?= $clientId === null ? '/clients' : '/clients/' . (int) $clientId ?>">Annuler</a>
</section>

<section class="dashboard-section">
    <form method="post"
        action="<?= $clientId === null ? '/clients' : '/clients/' . (int) $clientId . '/modifier' ?>"
        class="auth-form table-card p-3 p-md-4"
        data-loading data-loading-label="Enregistrement...">
        <input type="hidden" name="csrf_token" value="<?= escape($csrfToken) ?>">

        <div class="mb-3">
            <label class="form-label" for="client-name">Nom complet <span aria-hidden="true">*</span></label>
            <input class="form-control" id="client-name" name="nom" type="text" maxlength="100" required
                autocomplete="name" value="<?= escape($formValues['nom'] ?? '') ?>">
        </div>

        <div class="mb-3">
            <label class="form-label" for="client-phone">Téléphone <span aria-hidden="true">*</span></label>
            <input class="form-control" id="client-phone" name="telephone" type="tel" maxlength="30" required
                autocomplete="tel" value="<?= escape($formValues['telephone'] ?? '') ?>">
        </div>

        <div class="mb-3">
            <label class="form-label" for="client-email">Adresse e-mail</label>
            <input class="form-control" id="client-email" name="email" type="email" maxlength="254"
                autocomplete="email" value="<?= escape($formValues['email'] ?? '') ?>">
        </div>

        <div class="mb-3">
            <label class="form-label" for="client-address">Adresse</label>
            <textarea class="form-control" id="client-address" name="adresse" maxlength="255" rows="3"><?= escape($formValues['adresse'] ?? '') ?></textarea>
        </div>

        <button class="btn btn-success" type="submit">Enregistrer</button>
    </form>
</section>
