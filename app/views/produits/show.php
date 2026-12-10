<section class="page-heading">
    <div>
        <span class="eyebrow">Voyage · <?= escape($product['categorie_nom']) ?></span>
        <h1><?= escape($product['nom']) ?></h1>
        <div class="trip-facts" aria-label="Informations principales du voyage">
            <div class="trip-fact trip-fact-price">
                <span>Prix par place</span>
                <strong><?= number_format((int) $product['prix'], 0, ',', ' ') ?> Ar</strong>
            </div>
            <div class="trip-fact">
                <span>Date et heure de départ</span>
                <strong><?= $product['date_depart'] !== '' ? escape(date('d/m/Y à H:i', strtotime($product['date_depart']))) : 'À définir' ?></strong>
            </div>
            <div class="trip-fact">
                <span>Places disponibles</span>
                <strong><?= (int) $product['places_disponibles'] ?> / <?= (int) $product['places_totales'] ?></strong>
            </div>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-secondary" href="/produits">Retour aux services</a>
        <?php if ((int) $product['actif'] === 1 && (int) $product['places_disponibles'] > 0): ?>
            <?php if ($user): ?>
                <a class="btn btn-success" href="/commandes/nouveau?produit=<?= (int) $product['id'] ?>">Réserver une place</a>
            <?php else: ?>
                <a class="btn btn-success" href="/login">Se connecter pour réserver</a>
            <?php endif; ?>
        <?php endif; ?>
        <?php if ($canManageCatalog): ?>
            <a class="btn btn-success" href="/produits/<?= (int) $product['id'] ?>/modifier">Modifier</a>
        <?php endif; ?>
    </div>
</section>

<section class="dashboard-section">
    <?php if (!empty($product['description'])): ?>
        <article class="table-card p-3 p-md-4 mb-3">
            <h2 class="h5">Informations</h2>
            <p class="mb-0"><?= nl2br(escape($product['description'])) ?></p>
        </article>
    <?php endif; ?>

    <?php if ($canManageCatalog): ?>
        <p class="text-secondary">Utilisé dans <?= (int) $orderLineCount ?> ligne<?= (int) $orderLineCount === 1 ? '' : 's' ?> de commande.</p>
        <div class="d-flex flex-wrap gap-2">
            <form method="post" action="/produits/<?= (int) $product['id'] ?>/etat"
                data-confirm="<?= (int) $product['actif'] === 1 ? 'Désactiver ce service ?' : 'Réactiver ce service ?' ?>"
                data-loading data-loading-label="Mise à jour...">
                <input type="hidden" name="csrf_token" value="<?= escape($csrfToken) ?>">
                <input type="hidden" name="actif" value="<?= (int) $product['actif'] === 1 ? '0' : '1' ?>">
                <button class="btn btn-outline-secondary" type="submit"><?= (int) $product['actif'] === 1 ? 'Désactiver' : 'Réactiver' ?></button>
            </form>
            <?php if ((int) $orderLineCount === 0): ?>
                <form method="post" action="/produits/<?= (int) $product['id'] ?>/supprimer"
                    data-confirm="Supprimer définitivement ce service ?" data-loading data-loading-label="Suppression...">
                    <input type="hidden" name="csrf_token" value="<?= escape($csrfToken) ?>">
                    <button class="btn btn-outline-danger" type="submit">Supprimer</button>
                </form>
            <?php else: ?>
                <span class="align-self-center text-secondary">Ce service est lié à des commandes; désactivez-le pour le retirer du catalogue.</span>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>
