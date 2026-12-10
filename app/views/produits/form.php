<section class="page-heading">
    <div>
        <span class="eyebrow">Départs programmés</span>
        <h1><?= escape($pageTitle) ?></h1>
        <p>Chaque service représente un départ précis; les places numérotées sont réservées selon sa capacité.</p>
    </div>
    <a class="btn btn-outline-secondary" href="<?= $productId === null ? '/produits' : '/produits/' . (int) $productId ?>">Annuler</a>
</section>

<section class="dashboard-section">
    <form method="post" action="<?= $productId === null ? '/produits' : '/produits/' . (int) $productId . '/modifier' ?>"
        class="auth-form table-card p-3 p-md-4" data-loading data-loading-label="Enregistrement...">
        <input type="hidden" name="csrf_token" value="<?= escape($csrfToken) ?>">
        <div class="mb-3">
            <label class="form-label" for="product-name">Nom du voyage / itinéraire <span aria-hidden="true">*</span></label>
            <input class="form-control" id="product-name" name="nom" type="text" maxlength="120" required
                value="<?= escape($formValues['nom'] ?? '') ?>">
        </div>
        <div class="mb-3">
            <label class="form-label" for="product-description">Description</label>
            <textarea class="form-control" id="product-description" name="description" maxlength="1000" rows="3"><?= escape($formValues['description'] ?? '') ?></textarea>
        </div>
        <div class="mb-3">
            <label class="form-label" for="product-price">Prix (Ar) <span aria-hidden="true">*</span></label>
            <input class="form-control" id="product-price" name="prix" type="number" min="0" step="1" required
                value="<?= escape($formValues['prix'] ?? '') ?>">
        </div>
        <div class="mb-3">
            <label class="form-label" for="product-departure">Date et heure de départ <span aria-hidden="true">*</span></label>
            <input class="form-control" id="product-departure" name="date_depart" type="datetime-local" required
                value="<?= escape($formValues['date_depart'] ?? '') ?>">
        </div>
        <div class="mb-3">
            <label class="form-label" for="product-seats">Nombre total de places <span aria-hidden="true">*</span></label>
            <input class="form-control" id="product-seats" name="places_totales" type="number" min="1" step="1" required
                value="<?= escape($formValues['places_totales'] ?? '') ?>">
        </div>
        <div class="mb-3">
            <label class="form-label" for="product-category">Catégorie <span aria-hidden="true">*</span></label>
            <select class="form-select" id="product-category" name="categorie_id" required>
                <option value="">Choisir une catégorie</option>
                <?php foreach ($categories as $item): ?>
                    <option value="<?= (int) $item['id'] ?>" <?= (string) ($formValues['categorie_id'] ?? '') === (string) $item['id'] ? 'selected' : '' ?>>
                        <?= escape($item['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (!$categories): ?>
                <p class="form-text">Créez d'abord une catégorie avant d'ajouter un service.</p>
            <?php endif; ?>
        </div>
        <div class="mb-3">
            <label class="form-label" for="product-active">État</label>
            <select class="form-select" id="product-active" name="actif">
                <option value="1" <?= ($formValues['actif'] ?? '1') === '1' ? 'selected' : '' ?>>Actif</option>
                <option value="0" <?= ($formValues['actif'] ?? '1') === '0' ? 'selected' : '' ?>>Inactif</option>
            </select>
        </div>
        <button class="btn btn-success" type="submit" <?= !$categories ? 'disabled' : '' ?>>Enregistrer</button>
    </form>
</section>
