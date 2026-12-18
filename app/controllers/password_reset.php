<?php

function passwordResetLink(string $token): string
{
    return '/reset-password?token=' . rawurlencode($token);
}

function passwordResetDecoyDemo(string $recipient): array
{
    $createdAt = DateMetier::now();

    return [
        'mode' => 'decoy',
        'email_id' => null,
        'user_id' => null,
        'token' => PasswordReset::generateToken(),
        'recipient' => $recipient,
        'created_at' => $createdAt->format('Y-m-d H:i:s'),
        'expires_at' => $createdAt
            ->modify('+' . PasswordReset::TOKEN_TTL_MINUTES . ' minutes')
            ->format('Y-m-d H:i:s'),
    ];
}

function passwordResetDemoEmail(?array $demo): ?array
{
    if (!is_array($demo) || !isset($demo['token']) || !is_string($demo['token'])) {
        return null;
    }

    if (($demo['mode'] ?? '') === 'database') {
        $emailId = filter_var($demo['email_id'] ?? null, FILTER_VALIDATE_INT);
        $userId = filter_var($demo['user_id'] ?? null, FILTER_VALIDATE_INT);
        if ($emailId === false || $userId === false) {
            return null;
        }

        $statement = Flight::app()->get('db')->prepare(
            'SELECT id, utilisateur_id, destinataire_email, sujet, contenu, type, date_creation
             FROM emails
             WHERE id = :id AND utilisateur_id = :user_id AND type = :type
             LIMIT 1'
        );
        $statement->execute([
            'id' => $emailId,
            'user_id' => $userId,
            'type' => 'mot_de_passe',
        ]);
        $email = $statement->fetch(PDO::FETCH_ASSOC);

        return $email ?: null;
    }

    return [
        'id' => null,
        'utilisateur_id' => null,
        'destinataire_email' => (string) ($demo['recipient'] ?? ''),
        'sujet' => Email::PASSWORD_RESET_SUBJECT,
        'contenu' => Email::passwordResetMessage(),
        'type' => 'mot_de_passe',
        'date_creation' => (string) ($demo['created_at'] ?? DateMetier::nowForDatabase()),
    ];
}

function passwordResetStatusMessage(string $status): string
{
    return match ($status) {
        'expired' => 'Ce lien de réinitialisation a expiré. Demandez un nouveau lien.',
        'used' => 'Ce lien de réinitialisation a déjà été utilisé. Demandez un nouveau lien.',
        default => 'Ce lien de réinitialisation est invalide. Demandez un nouveau lien.',
    };
}

function passwordResetStatusCode(string $status): int
{
    return $status === 'invalid' ? 400 : 410;
}

Flight::route('GET /forgot-password', function () {
    renderPage('auth/forgot_password.php', 'Mot de passe oublié', 'auth');
});

Flight::route('POST /forgot-password', function () {
    $submittedEmail = $_POST['email'] ?? '';
    if (!is_string($submittedEmail)) {
        $submittedEmail = '';
    }
    $submittedEmail = trim($submittedEmail);

    if (!validCsrfToken()) {
        Flight::app()->response()->status(400);
        renderPage('auth/forgot_password.php', 'Mot de passe oublié', 'auth', [
            'error' => 'Le formulaire a expiré. Veuillez réessayer.',
            'email' => $submittedEmail,
        ]);
        return;
    }

    if ($submittedEmail === '' || !filter_var($submittedEmail, FILTER_VALIDATE_EMAIL)) {
        Flight::app()->response()->status(422);
        renderPage('auth/forgot_password.php', 'Mot de passe oublié', 'auth', [
            'error' => 'Veuillez saisir une adresse e-mail valide.',
            'email' => $submittedEmail,
        ]);
        return;
    }

    $database = Flight::app()->get('db');
    $user = Utilisateur::findByEmail($database, $submittedEmail);
    $clientIp = (string) ($_SERVER['REMOTE_ADDR'] ?? 'inconnue');
    $rateLimited = !PasswordReset::canRequest($database, $submittedEmail, $clientIp);
    $demo = null;

    $createdAt = DateMetier::now();
    try {
        $database->beginTransaction();
        $requestId = PasswordReset::recordAttempt($database, $submittedEmail, $clientIp, $createdAt);

        if ($user !== null && !$rateLimited) {
            $token = PasswordReset::generateToken();
            PasswordReset::invalidateActive(
                $database,
                (int) $user['id'],
                $createdAt->format('Y-m-d H:i:s')
            );
            $emailId = Email::createPasswordReset($database, (int) $user['id']);
            $reset = PasswordReset::create(
                $database,
                (int) $user['id'],
                $emailId,
                $token,
                $createdAt,
                $requestId
            );
            $database->commit();

            $demo = [
                'mode' => 'database',
                'email_id' => $emailId,
                'user_id' => (int) $user['id'],
                'token' => $token,
                'recipient' => $user['email'],
                'created_at' => $createdAt->format('Y-m-d H:i:s'),
                'expires_at' => $reset['date_expiration'],
            ];
        } else {
            $database->commit();
        }
    } catch (Throwable $exception) {
        if ($database->inTransaction()) {
            $database->rollBack();
        }
        error_log('Échec de préparation d’une réinitialisation de mot de passe.');
    }

    if ($demo === null) {
        $existingDemo = $_SESSION['password_reset_demo'] ?? null;
        $existingExpiration = is_array($existingDemo)
            ? DateMetier::parse((string) ($existingDemo['expires_at'] ?? ''))
            : null;
        if (
            is_array($existingDemo)
            && ($existingDemo['mode'] ?? '') === 'database'
            && $user !== null
            && (int) ($existingDemo['user_id'] ?? 0) === (int) $user['id']
            && $existingExpiration !== null
            && $existingExpiration > DateMetier::now()
        ) {
            // Une demande trop rapprochée ne détruit pas l'e-mail encore valable.
            $demo = $existingDemo;
        }
    }

    // Une demande inconnue ou limitée produit exactement le même écran de confirmation.
    $_SESSION['password_reset_demo'] = $demo ?? passwordResetDecoyDemo($submittedEmail);

    renderPage('auth/forgot_password_sent.php', 'Demande de réinitialisation', 'auth');
});

Flight::route('GET /forgot-password/email', function () {
    $demo = $_SESSION['password_reset_demo'] ?? null;
    $email = passwordResetDemoEmail($demo);

    renderPage(
        'auth/reset_email.php',
        is_array($email) ? (string) $email['sujet'] : 'Réinitialisation du mot de passe',
        'auth',
        [
            'resetEmail' => $email,
            'resetUrl' => $email === null || !is_array($demo)
                ? null
                : passwordResetLink((string) $demo['token']),
        ]
    );
});

Flight::route('GET /reset-password', function () {
    $token = $_GET['token'] ?? '';
    if (!is_string($token)) {
        $token = '';
    }

    $status = PasswordReset::status(Flight::app()->get('db'), $token);
    if ($status['status'] !== 'valid') {
        Flight::app()->response()->status(passwordResetStatusCode($status['status']));
        renderPage('auth/reset_password.php', 'Réinitialiser le mot de passe', 'auth', [
            'resetError' => passwordResetStatusMessage($status['status']),
            'token' => '',
        ]);
        return;
    }

    renderPage('auth/reset_password.php', 'Réinitialiser le mot de passe', 'auth', [
        'token' => $token,
    ]);
});

Flight::route('POST /reset-password', function () {
    if (!validCsrfToken()) {
        Flight::app()->response()->status(400);
        renderPage('auth/reset_password.php', 'Réinitialiser le mot de passe', 'auth', [
            'resetError' => 'Le formulaire a expiré. Veuillez réessayer.',
            'token' => '',
        ]);
        return;
    }

    $token = $_POST['token'] ?? '';
    if (!is_string($token)) {
        $token = '';
    }

    $status = PasswordReset::status(Flight::app()->get('db'), $token);
    if ($status['status'] !== 'valid') {
        Flight::app()->response()->status(passwordResetStatusCode($status['status']));
        renderPage('auth/reset_password.php', 'Réinitialiser le mot de passe', 'auth', [
            'resetError' => passwordResetStatusMessage($status['status']),
            'token' => '',
        ]);
        return;
    }

    $newPassword = $_POST['nouveau_mot_de_passe'] ?? '';
    $passwordConfirmation = $_POST['confirmation_mot_de_passe'] ?? '';
    $error = '';

    if (!is_string($newPassword) || !is_string($passwordConfirmation)) {
        $error = 'Veuillez vérifier les informations saisies.';
    } elseif (strlen($newPassword) < 8) {
        $error = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
    } elseif ($newPassword !== $passwordConfirmation) {
        $error = 'Les nouveaux mots de passe ne correspondent pas.';
    }

    if ($error !== '') {
        Flight::app()->response()->status(422);
        renderPage('auth/reset_password.php', 'Réinitialiser le mot de passe', 'auth', [
            'error' => $error,
            'token' => $token,
        ]);
        return;
    }

    $database = Flight::app()->get('db');
    $reset = $status['reset'];
    $usedAt = DateMetier::nowForDatabase();

    try {
        $database->beginTransaction();
        if (!PasswordReset::consume($database, (int) $reset['id'], $usedAt)) {
            $database->rollBack();
            Flight::app()->response()->status(410);
            renderPage('auth/reset_password.php', 'Réinitialiser le mot de passe', 'auth', [
                'resetError' => passwordResetStatusMessage('used'),
                'token' => '',
            ]);
            return;
        }
        PasswordReset::invalidateActive($database, (int) $reset['utilisateur_id'], $usedAt);
        Utilisateur::updatePassword($database, (int) $reset['utilisateur_id'], $newPassword);
        $database->commit();
    } catch (Throwable $exception) {
        if ($database->inTransaction()) {
            $database->rollBack();
        }
        throw $exception;
    }

    Email::notifyAccount($database, (int) $reset['utilisateur_id'], 'mot_de_passe');
    unset($_SESSION['password_reset_demo']);
    $_SESSION['flash_message'] = 'Votre mot de passe a été réinitialisé. Vous pouvez vous connecter.';
    Flight::redirect('/login');
});
