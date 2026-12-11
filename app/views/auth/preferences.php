<section class="page-heading">
    <div>
        <span class="eyebrow"><?= escape(tr('prefs.eyebrow')) ?></span>
        <h1><?= escape(tr('prefs.title')) ?></h1>
        <p><?= escape(tr('prefs.subtitle')) ?></p>
    </div>
</section>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger" role="alert"><?= escape($error) ?></div>
<?php endif; ?>

<section class="dashboard-section">
    <form method="post" action="/preferences" class="auth-form" data-loading data-loading-label="Enregistrement...">
        <input type="hidden" name="csrf_token" value="<?= escape($csrfToken) ?>">

        <div class="mb-4">
            <label class="form-label" for="langue"><?= escape(tr('prefs.language')) ?></label>
            <select class="form-select" id="langue" name="langue" required>
                <?php foreach ($data['languages'] as $code => $label): ?>
                    <option value="<?= escape($code) ?>" <?= $data['preferences']['langue'] === $code ? 'selected' : '' ?>>
                        <?= escape($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <p class="form-text"><?= escape(tr('prefs.language_help')) ?></p>
        </div>

        <div class="form-check mb-2">
            <input
                class="form-check-input"
                id="notifications"
                name="notifications"
                type="checkbox"
                value="1"
                <?= $data['preferences']['notifications'] === 1 ? 'checked' : '' ?>
            >
            <label class="form-check-label" for="notifications">
                <?= escape(tr('prefs.notifications')) ?>
            </label>
        </div>
        <p class="form-text mb-4"><?= escape(tr('prefs.notifications_help')) ?></p>

        <button class="btn btn-orange" type="submit"><?= escape(tr('prefs.save')) ?></button>
    </form>
</section>
