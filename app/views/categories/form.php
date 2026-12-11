<section class="page-heading">
    <div>
        <span class="eyebrow">Catalogue</span>
        <h1><?= escape($pageTitle) ?></h1>
        <p>Les catégories permettent de classer les services proposés.</p>
    </div>
    <a class="btn btn-outline-secondary" href="<?= $categoryId === null ? '/categories' : '/categories/' . (int) $categoryId ?>">Annuler</a>
</section>

<section class="dashboard-section">
    <form method="post" action="<?= $categoryId === null ? '/categories' : '/categories/' . (int) $categoryId . '/modifier' ?>"
        class="auth-form table-card p-3 p-md-4" data-loading data-loading-label="Enregistrement...">
        <input type="hidden" name="csrf_token" value="<?= escape($csrfToken) ?>">
        <div class="mb-3">
            <label class="form-label" for="category-name">Nom de la catégorie <span aria-hidden="true">*</span></label>
            <input class="form-control" id="category-name" name="nom" type="text" maxlength="100" required
                value="<?= escape($formValues['nom'] ?? '') ?>" autocomplete="off">
        </div>
        <button class="btn btn-success" type="submit">Enregistrer</button>
    </form>
</section>
