<?php
$resetEmail = $data['resetEmail'] ?? null;
$resetUrl = $data['resetUrl'] ?? null;
?>

<?php if (!is_array($resetEmail)): ?>
    <div class="auth-heading">
        <span class="eyebrow">E-mail simulé — Non envoyé</span>
        <h1>Aucun e-mail simulé disponible</h1>
        <p>La demande de démonstration n’est plus disponible dans cette session.</p>
    </div>
    <p><a class="btn btn-emerald w-100" href="/forgot-password">Demander un nouveau lien</a></p>
<?php else: ?>
    <div class="auth-heading">
        <span class="eyebrow">E-mail simulé — Non envoyé</span>
        <h1><?= escape($resetEmail['sujet']) ?></h1>
        <p><?= escape($resetEmail['date_creation']) ?></p>
    </div>

    <div class="alert alert-info" role="status">
        E-mail simulé — Non envoyé. Ce message est enregistré localement et n’a pas été expédié.
    </div>

    <dl class="row">
        <dt class="col-sm-4">Destinataire</dt>
        <dd class="col-sm-8"><?= escape($resetEmail['destinataire_email']) ?></dd>
        <dt class="col-sm-4">Objet</dt>
        <dd class="col-sm-8"><?= escape($resetEmail['sujet']) ?></dd>
    </dl>

    <div class="border rounded p-3 mb-4">
        <p class="mb-0">
            <?= nl2br(escape(str_replace(
                Email::PASSWORD_RESET_PLACEHOLDER,
                (string) $resetUrl,
                $resetEmail['contenu']
            ))) ?>
        </p>
    </div>

    <?php if (is_string($resetUrl) && $resetUrl !== ''): ?>
        <p><a class="btn btn-emerald w-100" href="<?= escape($resetUrl) ?>">Choisir un nouveau mot de passe</a></p>
    <?php endif; ?>
<?php endif; ?>

<p class="auth-switch"><a href="/login">Retour à la connexion</a></p>
