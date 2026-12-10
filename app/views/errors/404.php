<section class="notice-card text-center bg-white rounded-4 shadow-sm p-5">
    <span class="eyebrow">Erreur 404</span>
    <h1 class="h2">Page introuvable</h1>
    <p class="text-secondary">La page demandée n'existe pas ou n'est plus disponible.</p>
    <?php if (!$user): ?>
        <a class="btn btn-success" href="/">Retour à l'accueil</a>
    <?php elseif (in_array($user['role'], ['administrateur', 'gestionnaire'], true)): ?>
        <a class="btn btn-success" href="/dashboard">Retour au tableau de bord</a>
    <?php else: ?>
        <a class="btn btn-success" href="/">Retour à l'accueil</a>
    <?php endif; ?>
</section>
