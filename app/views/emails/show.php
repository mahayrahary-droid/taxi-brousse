<?php
$createdAt = DateMetier::parse((string) $email['date_creation']);
$formattedDate = $createdAt === null
    ? (string) $email['date_creation']
    : $createdAt->format('d/m/Y à H:i');
?>
<section class="page-heading">
    <div>
        <span class="eyebrow">Message</span>
        <h1><?= escape($email['sujet']) ?></h1>
        <p><?= escape(Email::typeLabel($email['type'])) ?> · <?= escape($formattedDate) ?></p>
    </div>
</section>

<section class="dashboard-section">
    <?php if ($error !== ''): ?><div class="alert alert-danger" role="alert"><?= escape($error) ?></div><?php endif; ?>
    <article class="table-card p-4">
        <dl class="row mb-4">
            <dt class="col-sm-3">Destinataire</dt>
            <dd class="col-sm-9"><?= escape($email['destinataire_email']) ?></dd>
            <dt class="col-sm-3">Objet</dt>
            <dd class="col-sm-9"><?= escape($email['sujet']) ?></dd>
            <dt class="col-sm-3">Date</dt>
            <dd class="col-sm-9"><?= escape($formattedDate) ?></dd>
            <?php if ($user['role'] === 'administrateur' && (int) $email['utilisateur_id'] !== (int) $user['id']): ?>
                <dt class="col-sm-3">État du destinataire</dt>
                <dd class="col-sm-9"><?= (int) $email['lu'] === 1 ? 'Lu' : 'Non lu' ?></dd>
            <?php endif; ?>
        </dl>
        <?php
        $messageContent = str_replace(
            Email::PASSWORD_RESET_PLACEHOLDER,
            'Pour votre sécurité, le lien de réinitialisation n’est pas affiché dans cet aperçu.',
            $email['contenu']
        );
        ?>
        <div class="border rounded p-3 mb-4"><p class="mb-0"><?= nl2br(escape($messageContent)) ?></p></div>
        <p class="text-muted small">Démonstration locale : ce message est conservé dans l’application et n’a pas été expédié.</p>
        <?php if ((int) $email['utilisateur_id'] === (int) $user['id'] && (int) $email['lu'] === 0): ?>
            <form method="post" action="/emails/<?= (int) $email['id'] ?>/lire" class="mb-3">
                <input type="hidden" name="csrf_token" value="<?= escape($csrfToken) ?>">
                <button class="btn btn-success" type="submit">Marquer comme lu</button>
            </form>
        <?php endif; ?>
        <a class="btn btn-outline-secondary" href="/emails">Retour à la boîte de réception</a>
    </article>
</section>
