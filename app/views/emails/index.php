<?php
$role = $user['role'] ?? 'utilisateur';
$categoryOptions = ['' => 'Toutes les catégories'];
$inboxDescription = 'Retrouvez ici les notifications liées à votre compte, vos réservations et vos paiements.';

if ($role === 'administrateur') {
    $categoryOptions['compte'] = 'Comptes et sécurité';
    $inboxDescription = 'Retrouvez ici les notifications de sécurité, les demandes de réinitialisation et les événements importants concernant les comptes.';
} elseif ($role === 'gestionnaire') {
    $categoryOptions['reservation'] = 'Réservations';
    $categoryOptions['paiement'] = 'Paiements';
    $inboxDescription = 'Retrouvez ici les notifications opérationnelles liées aux réservations et aux paiements.';
} else {
    $categoryOptions['compte'] = 'Compte';
    $categoryOptions['reservation'] = 'Réservation';
    $categoryOptions['paiement'] = 'Paiement';
}
?>
<section class="page-heading">
    <div>
        <span class="eyebrow">Notifications</span>
        <h1>Boîte de réception</h1>
        <p><?= escape($inboxDescription) ?></p>
    </div>
</section>

<section class="dashboard-section">
    <form class="table-tools" method="get" action="/emails">
        <label class="visually-hidden" for="email-category">Catégorie</label>
        <select class="form-select" id="email-category" name="categorie">
            <?php foreach ($categoryOptions as $value => $label): ?>
                <option value="<?= escape($value) ?>" <?= $emailCategory === $value ? 'selected' : '' ?>><?= escape($label) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-success" type="submit">Filtrer</button>
    </form>

    <div class="table-responsive table-card">
        <table class="table align-middle mb-0">
            <thead><tr><th>État</th><th>Objet</th><th>Catégorie</th><th>Date</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($emails as $message): ?>
                <tr>
                    <td><?= (int) $message['lu'] === 1 ? 'Lu' : 'Non lu' ?></td>
                    <td><strong><?= escape($message['sujet']) ?></strong></td>
                    <td><?= escape(Email::typeLabel($message['type'])) ?></td>
                    <td><?= escape($message['date_creation']) ?></td>
                    <td><a class="btn btn-outline-success btn-sm" href="/emails/<?= (int) $message['id'] ?>">Voir</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if (!$emails): ?><p class="alert alert-info mt-3">Aucun message pour cette catégorie.</p><?php endif; ?>
    <nav class="d-flex justify-content-between align-items-center mt-3" aria-label="Pagination des messages">
        <span>Page <?= (int) $page ?> sur <?= (int) $totalPages ?> · <?= (int) $total ?> message<?= $total === 1 ? '' : 's' ?></span>
        <?php if ($page > 1): ?>
            <a class="btn btn-outline-secondary" href="?<?= escape(http_build_query(['categorie' => $emailCategory, 'page' => $page - 1])) ?>">Précédent</a>
        <?php endif; ?>
        <?php if ($page < $totalPages): ?>
            <a class="btn btn-outline-secondary" href="?<?= escape(http_build_query(['categorie' => $emailCategory, 'page' => $page + 1])) ?>">Suivant</a>
        <?php endif; ?>
    </nav>
</section>
