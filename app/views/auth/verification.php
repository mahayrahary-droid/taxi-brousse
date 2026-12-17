<?php if ($alreadyVerified): ?>
    <div class="alert alert-success">
        <h4>E-mail déjà validée</h4>
        <p>Votre adresse e-mail a déjà été validée. Vous pouvez vous connecter.</p>
    </div>
<?php elseif ($success): ?>
    <div class="alert alert-success">
        <h4>E-mail validée avec succès</h4>
        <p>Votre adresse e-mail a été validée. Vous pouvez maintenant vous connecter.</p>
    </div>
<?php elseif ($error): ?>
    <div class="alert alert-danger">
        <h4>Erreur</h4>
        <p><?php echo htmlspecialchars($error); ?></p>
    </div>
<?php endif; ?>

<?php if (!($alreadyVerified ?? false) && !$success): ?>
    <?php if (isset($tokenValid) && $tokenValid): ?>
        <form method="POST" action="/verifier-email">
            <input type="hidden" name="email" value="<?php echo htmlspecialchars($email ?? ''); ?>">
            <input type="hidden" name="token" value="<?php echo htmlspecialchars($token ?? ''); ?>">
            <button type="submit" class="btn btn-primary">Réenvoyer le lien de validation</button>
        </form>
    <?php else: ?>
        <p>Veuillez cliquer sur le lien reçu par e-mail pour valider votre adresse.</p>
        <?php if (isset($token)): ?>
            <p>Lien de validation : <code>/verifier-email/<?php echo htmlspecialchars($token); ?></code></p>
        <?php endif; ?>
    <?php endif; ?>
<?php endif; ?>