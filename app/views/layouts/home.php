<section class="hero-panel">
    <div class="hero-copy">
        <span class="eyebrow">Coopérative taxi-brousse</span>
        <h1>Voyager ensemble,<br><span>gérer simplement.</span></h1>
        <p>Un espace clair pour les membres et l’équipe de gestion de la coopérative.</p>

        <?php if ($user): ?>
            <?php if (in_array($user['role'], ['administrateur', 'gestionnaire'], true)): ?>
                <a class="btn btn-orange btn-lg" href="/dashboard">Ouvrir mon espace</a>
            <?php endif; ?>
        <?php else: ?>
            <div class="hero-actions">
                <a class="btn btn-orange btn-lg" href="/register">Créer un compte</a>
                <a class="btn btn-outline-light btn-lg" href="/login">Se connecter</a>
            </div>
        <?php endif; ?>
    </div>

    <div class="hero-side-card">
        <span class="hero-card-label">TaxiBrousse Manager</span>
        <div class="route-mark" aria-hidden="true">
            <span class="route-dot"></span>
            <span class="route-line"></span>
            <span class="route-dot route-dot-end"></span>
        </div>
        <p class="mb-1">Une coopérative, un espace commun.</p>
        <small>Administration et gestion au même endroit.</small>
    </div>
</section>
