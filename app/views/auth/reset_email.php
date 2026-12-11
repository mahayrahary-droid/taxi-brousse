<?php
$resetEmail = $data['resetEmail'] ?? null;
$resetUrl = $data['resetUrl'] ?? null;
$createdAt = is_array($resetEmail) ? DateMetier::parse((string) $resetEmail['date_creation']) : null;
$formattedDate = $createdAt === null
    ? (is_array($resetEmail) ? (string) $resetEmail['date_creation'] : '')
    : $createdAt->format('d/m/Y à H:i');
?>

<?php if (!is_array($resetEmail)): ?>
    <div class="auth-heading">
        <span class="eyebrow">Réinitialisation du mot de passe</span>
        <h1>Message indisponible</h1>
        <p>La demande de réinitialisation n’est plus disponible dans cette session.</p>
    </div>
    <p><a class="btn btn-emerald w-100" href="/forgot-password">Demander un nouveau lien</a></p>
<?php else: ?>
    <article class="border rounded p-4 mb-3">
        <header class="border-bottom pb-3 mb-3">
            <p class="text-muted small mb-1">TaxiBrousse Manager</p>
            <h1 class="h4 mb-2"><?= escape($resetEmail['sujet']) ?></h1>
            <p class="text-muted small mb-0">
                À : <?= escape($resetEmail['destinataire_email']) ?> · <?= escape($formattedDate) ?>
            </p>
        </header>

        <div class="mb-4">
            <p class="mb-0">
                <?= nl2br(escape(str_replace(
                    Email::PASSWORD_RESET_PLACEHOLDER,
                    (string) $resetUrl,
                    $resetEmail['contenu']
                ))) ?>
            </p>
        </div>

        <?php if (is_string($resetUrl) && $resetUrl !== ''): ?>
            <p class="mb-0"><a class="btn btn-emerald w-100" href="<?= escape($resetUrl) ?>">Choisir un nouveau mot de passe</a></p>
        <?php endif; ?>
    </article>

    <p class="text-muted small text-center">
        Démonstration locale : ce message est conservé dans l’application et n’a pas été expédié.
    </p>
<?php endif; ?>

<p class="auth-switch"><a href="/login">Retour à la connexion</a></p>
