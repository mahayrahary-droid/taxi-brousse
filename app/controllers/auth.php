<?php

Flight::route('GET /', function () {
    renderPage('layouts/home.php', 'Accueil');
});

Flight::route('GET /register', function () {
    renderPage('auth/register.php', 'Créer un compte', 'auth');
});

Flight::route('POST /register', function () {
    if (!validCsrfToken()) {
        Flight::app()->response()->status(400);
        renderPage('auth/register.php', 'Créer un compte', 'auth', [
            'error' => 'Le formulaire a expiré. Veuillez réessayer.',
        ]);
        return;
    }

    $name = $_POST['nom'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['mot_de_passe'] ?? '';
    $passwordConfirmation = $_POST['confirmation'] ?? '';

    if (
        !is_string($name)
        || !is_string($email)
        || !is_string($password)
        || !is_string($passwordConfirmation)
    ) {
        $error = 'Veuillez vérifier les informations saisies.';
    } elseif (trim($name) === '' || strlen(trim($name)) > 100) {
        $error = 'Le nom est obligatoire et ne peut pas dépasser 100 caractères.';
    } elseif (!filter_var(trim($email), FILTER_VALIDATE_EMAIL)) {
        $error = 'Veuillez saisir une adresse e-mail valide.';
    } elseif (strlen($password) < 8) {
        $error = 'Le mot de passe doit contenir au moins 8 caractères.';
    } elseif ($password !== $passwordConfirmation) {
        $error = 'Les mots de passe ne correspondent pas.';
    } else {
        $database = Flight::app()->get('db');
        $email = trim($email);
        $existingUser = Utilisateur::findByEmail($database, $email);

        if ($existingUser) {
            $error = 'Cette adresse e-mail est déjà utilisée.';
        } else {
            $userId = AuditLog::transaction($database, function () use (
                $database,
                $name,
                $email,
                $password
            ): int {
                $userId = Utilisateur::create($database, trim($name), $email, $password);
                AuditLog::record(
                    $database,
                    $userId,
                    'account.registered',
                    'utilisateur',
                    $userId
                );

                return $userId;
            });
            Utilisateur::resendVerificationLink($database, trim($email));
            $_SESSION['user_id'] = $userId;
            session_regenerate_id(true);
            $_SESSION['flash_message'] = 'Un lien de validation a été envoyé à votre adresse e-mail. Veuillez vérifier votre boîte de réception.';
            Flight::redirect('/');
            return;
        }
    }

    renderPage('auth/register.php', 'Créer un compte', 'auth', ['error' => $error]);
});

Flight::route('GET /login', function () {
    renderPage('auth/login.php', 'Connexion', 'auth');
});

Flight::route('POST /login', function () {
    if (!validCsrfToken()) {
        Flight::app()->response()->status(400);
        renderPage('auth/login.php', 'Connexion', 'auth', [
            'error' => 'Le formulaire a expiré. Veuillez réessayer.',
        ]);
        return;
    }

    $email = $_POST['email'] ?? '';
    $password = $_POST['mot_de_passe'] ?? '';

    if (!is_string($email) || !is_string($password)) {
        renderPage('auth/login.php', 'Connexion', 'auth', [
            'error' => 'Adresse e-mail ou mot de passe incorrect.',
        ]);
        return;
    }

    $email = trim($email);
    $database = Flight::app()->get('db');
    $user = Utilisateur::findByEmail($database, $email);

    if ($user && !Utilisateur::isEmailVerified($database, (int) $user['id'])) {
        AuditLog::record(
            $database,
            null,
            'auth.login_unverified',
            'utilisateur',
            (int) $user['id'],
            ['email' => $email]
        );
    }

    if (!$user || !password_verify($password, $user['mot_de_passe'])) {
        AuditLog::record(
            $database,
            $user ? (int) $user['id'] : null,
            'auth.login_failed',
            'utilisateur',
            $user ? (int) $user['id'] : null,
            ['email' => $email]
        );
        renderPage('auth/login.php', 'Connexion', 'auth', [
            'error' => 'Adresse e-mail ou mot de passe incorrect.',
        ]);
        return;
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['flash_message'] = 'Connexion réussie.';
    Flight::redirect($user['role'] === 'utilisateur' ? '/' : '/dashboard');
});

Flight::route('GET /verifier-email/@token', function ($token) {
    $database = Flight::app()->get('db');
    $tokenData = Utilisateur::findByVerificationToken($database, $token);

    if (!$tokenData) {
        Flight::app()->response()->status(410);
        renderPage('auth/verification.php', 'Validation e-mail', 'auth', [
            'token' => $token,
            'valid' => false,
            'error' => 'Ce lien de validation est invalide ou a expiré.',
        ]);
        return;
    }

    if ($tokenData['email_verified_at'] !== null) {
        Flight::app()->response()->status(200);
        renderPage('auth/verification.php', 'Validation e-mail', 'auth', [
            'token' => $token,
            'valid' => true,
            'alreadyVerified' => true,
        ]);
        return;
    }

    if (!Utilisateur::markEmailAsVerified($database, (int) $tokenData['id'])) {
        Flight::app()->response()->status(500);
        renderPage('auth/verification.php', 'Validation e-mail', 'auth', [
            'token' => $token,
            'valid' => true,
            'error' => 'Erreur lors de la validation de votre e-mail.',
        ]);
        return;
    }

    if (!Utilisateur::consumeVerificationToken($database, (int) $tokenData['id'])) {
        // Non-critical: token already consumed, but email was marked verified
    }

    renderPage('auth/verification.php', 'Validation e-mail', 'auth', [
        'token' => $token,
        'valid' => true,
        'success' => true,
    ]);
});

Flight::route('POST /verifier-email', function () {
    $email = $_POST['email'] ?? '';
    if (!is_string($email) || !filter_var(trim($email), FILTER_VALIDATE_EMAIL)) {
        Flight::app()->response()->status(422);
        renderPage('auth/verification.php', 'Validation e-mail', 'auth', [
            'error' => 'Veuillez saisir une adresse e-mail valide.',
        ]);
        return;
    }

    $database = Flight::app()->get('db');
    $sent = Utilisateur::resendVerificationLink($database, trim($email));

    if ($sent === false) {
        Flight::app()->response()->status(404);
        renderPage('auth/verification.php', 'Validation e-mail', 'auth', [
            'error' => 'Aucun compte trouvé avec cette adresse e-mail.',
        ]);
        return;
    }

    $_SESSION['flash_message'] = 'Un nouveau lien de validation a été envoyé à votre adresse e-mail.';
    Flight::redirect('/mot-de-passe-oublie');
});

Flight::route('GET /mot-de-passe-oublie', function () {
    if (currentUser()) {
        Flight::redirect('/dashboard');
        return;
    }

    renderPage('auth/forgot_password.php', 'Mot de passe oublié', 'auth');
});

Flight::route('POST /mot-de-passe-oublie', function () {
    if (!validCsrfToken()) {
        Flight::app()->response()->status(400);
        renderPage('auth/forgot_password.php', 'Mot de passe oublié', 'auth', [
            'error' => 'Le formulaire a expiré. Veuillez réessayer.',
        ]);
        return;
    }

    $email = $_POST['email'] ?? '';
    if (!is_string($email) || !filter_var(trim($email), FILTER_VALIDATE_EMAIL)) {
        Flight::app()->response()->status(422);
        renderPage('auth/forgot_password.php', 'Mot de passe oublié', 'auth', [
            'error' => 'Veuillez saisir une adresse e-mail valide.',
            'email' => is_string($email) ? trim($email) : '',
        ]);
        return;
    }

    $database = Flight::app()->get('db');
    $email = trim($email);
    $result = PasswordReset::request(
        $database,
        $email,
        (string) ($_SERVER['REMOTE_ADDR'] ?? 'inconnue')
    );
    if ($result['token'] !== null) {
        sendPasswordResetLink($email, passwordResetLink($result['token']));
    }

    $_SESSION['flash_message'] = PasswordReset::GENERIC_NOTICE;
    Flight::redirect('/mot-de-passe-oublie');
});

Flight::route('GET /reinitialiser-mot-de-passe/@token', function ($token) {
    $database = Flight::app()->get('db');
    $token = is_string($token) ? $token : '';
    $validation = PasswordReset::validate($database, $token);

    if ($validation['status'] !== 'valid') {
        Flight::app()->response()->status(410);
        renderPage('auth/reset_password.php', 'Réinitialiser le mot de passe', 'auth', [
            'token' => null,
            'tokenValid' => false,
            'error' => match ($validation['status']) {
                'expired' => 'Ce lien de réinitialisation a expiré. Demandez-en un nouveau.',
                'used' => 'Ce lien de réinitialisation a déjà été utilisé.',
                default => 'Ce lien de réinitialisation est invalide.',
            },
        ]);
        return;
    }

    renderPage('auth/reset_password.php', 'Réinitialiser le mot de passe', 'auth', [
        'token' => $token,
        'tokenValid' => true,
    ]);
});

Flight::route('POST /reinitialiser-mot-de-passe', function () {
    $database = Flight::app()->get('db');
    $token = $_POST['token'] ?? '';
    $token = is_string($token) ? $token : '';
    $password = $_POST['mot_de_passe'] ?? '';
    $confirmation = $_POST['confirmation'] ?? '';

    if (!validCsrfToken()) {
        Flight::app()->response()->status(400);
        renderPage('auth/reset_password.php', 'Réinitialiser le mot de passe', 'auth', [
            'token' => $token,
            'tokenValid' => PasswordReset::validate($database, $token)['status'] === 'valid',
            'error' => 'Le formulaire a expiré. Veuillez réessayer.',
        ]);
        return;
    }

    $error = null;
    if (!is_string($password) || !is_string($confirmation)) {
        $error = 'Veuillez vérifier les informations saisies.';
    } elseif (strlen($password) < 8) {
        $error = 'Le mot de passe doit contenir au moins 8 caractères.';
    } elseif ($password !== $confirmation) {
        $error = 'Les mots de passe ne correspondent pas.';
    }

    if ($error === null) {
        try {
            PasswordReset::consume($database, $token, $password);
            $_SESSION['flash_message'] = 'Votre mot de passe a été réinitialisé. Vous pouvez vous connecter.';
            Flight::redirect('/login');
            return;
        } catch (DomainException $exception) {
            $error = $exception->getMessage();
        }
    }

    renderPage('auth/reset_password.php', 'Réinitialiser le mot de passe', 'auth', [
        'token' => $token,
        'tokenValid' => PasswordReset::validate($database, $token)['status'] === 'valid',
        'error' => $error,
    ]);
});

Flight::route('POST /logout', function () {
    if (!validCsrfToken()) {
        Flight::app()->response()->status(400);
        echo 'Le formulaire a expiré. Veuillez réessayer.';
        return;
    }

    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['flash_message'] = 'Vous êtes maintenant déconnecté.';
    Flight::redirect('/');
});

Flight::route('GET /profile', function () {
    requireLogin();
    renderPage('auth/profile.php', 'Mon profil');
});

Flight::route('POST /profile', function () {
    $user = requireLogin();

    if (!validCsrfToken()) {
        Flight::app()->response()->status(400);
        renderPage('auth/profile.php', 'Mon profil', 'main', [
            'error' => 'Le formulaire a expiré. Veuillez réessayer.',
        ]);
        return;
    }

    $name = $_POST['nom'] ?? '';
    $email = $_POST['email'] ?? '';
    $currentPassword = $_POST['mot_de_passe_actuel'] ?? '';
    $newPassword = $_POST['nouveau_mot_de_passe'] ?? '';
    $passwordConfirmation = $_POST['confirmation_mot_de_passe'] ?? '';

    if (
        !is_string($name)
        || !is_string($email)
        || !is_string($currentPassword)
        || !is_string($newPassword)
        || !is_string($passwordConfirmation)
    ) {
        $error = 'Veuillez vérifier les informations saisies.';
    } elseif (trim($name) === '' || strlen(trim($name)) > 100) {
        $error = 'Le nom est obligatoire et ne peut pas dépasser 100 caractères.';
    } elseif (!filter_var(trim($email), FILTER_VALIDATE_EMAIL)) {
        $error = 'Veuillez saisir une adresse e-mail valide.';
    } elseif (
        ($newPassword !== '' || $passwordConfirmation !== '')
        && ($newPassword === '' || $passwordConfirmation === '')
    ) {
        $error = 'Veuillez saisir et confirmer le nouveau mot de passe.';
    } elseif ($newPassword !== '' && strlen($newPassword) < 8) {
        $error = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
    } elseif ($newPassword !== '' && $newPassword !== $passwordConfirmation) {
        $error = 'Les nouveaux mots de passe ne correspondent pas.';
    } else {
        $name = trim($name);
        $email = trim($email);
        $emailChanged = strcasecmp($email, $user['email']) !== 0;
        $passwordChanged = $newPassword !== '';
        $profileChanged = $name !== $user['nom'] || $emailChanged;
        $database = Flight::app()->get('db');

        if (!$profileChanged && !$passwordChanged) {
            $error = 'Aucune modification à enregistrer.';
        } elseif (
            ($emailChanged || $passwordChanged)
            && !Utilisateur::passwordMatches($database, (int) $user['id'], $currentPassword)
        ) {
            $error = 'Le mot de passe actuel est incorrect.';
        } elseif (
            $emailChanged
            && Utilisateur::emailInUse($database, $email, (int) $user['id'])
        ) {
            $error = 'Cette adresse e-mail est déjà utilisée.';
        } else {
            $database->beginTransaction();

            try {
                if ($profileChanged) {
                    Utilisateur::updateProfile($database, (int) $user['id'], $name, $email);

                    if ($user['role'] === 'utilisateur') {
                        Client::syncLinkedProfile($database, (int) $user['id'], $name, $email);
                    }
                    AuditLog::record(
                        $database,
                        (int) $user['id'],
                        'account.profile_updated',
                        'utilisateur',
                        (int) $user['id'],
                        ['fields' => array_values(array_filter([
                            $name !== $user['nom'] ? 'nom' : null,
                            $emailChanged ? 'email' : null,
                        ]))]
                    );
                }

                if ($passwordChanged) {
                    Utilisateur::updatePassword(
                        $database,
                        (int) $user['id'],
                        $newPassword
                    );
                    AuditLog::record(
                        $database,
                        (int) $user['id'],
                        'account.password_changed',
                        'utilisateur',
                        (int) $user['id']
                    );
                }

                $database->commit();
            } catch (Throwable $exception) {
                if ($database->inTransaction()) {
                    $database->rollBack();
                }
                throw $exception;
            }

            if ($passwordChanged) {
                session_regenerate_id(true);
            }
            unset($_SESSION['csrf_token']);
            $_SESSION['flash_message'] = 'Votre profil a été mis à jour.';
            Flight::redirect('/profile');
            return;
        }
    }

    Flight::app()->response()->status(422);
    renderPage('auth/profile.php', 'Mon profil', 'main', [
        'error' => $error,
        'name' => is_string($name) ? $name : '',
        'email' => is_string($email) ? $email : '',
    ]);
});

Flight::route('GET /preferences', function () {
    $user = requireLogin();
    $preferences = Preference::get(Flight::app()->get('db'), (int) $user['id']);

    renderPage('auth/preferences.php', 'Préférences', 'main', [
        'preferences' => $preferences,
        'languages' => Preference::LANGUAGES,
    ]);
});

Flight::route('POST /preferences', function () {
    $user = requireLogin();
    $database = Flight::app()->get('db');

    if (!validCsrfToken()) {
        Flight::app()->response()->status(400);
        renderPage('auth/preferences.php', 'Préférences', 'main', [
            'error' => 'Le formulaire a expiré. Veuillez réessayer.',
            'preferences' => Preference::get($database, (int) $user['id']),
            'languages' => Preference::LANGUAGES,
        ]);
        return;
    }

    $language = $_POST['langue'] ?? '';
    $notifications = isset($_POST['notifications']) && $_POST['notifications'] === '1';

    if (!is_string($language) || !array_key_exists($language, Preference::LANGUAGES)) {
        Flight::app()->response()->status(422);
        renderPage('auth/preferences.php', 'Préférences', 'main', [
            'error' => 'Veuillez choisir une langue valide.',
            'preferences' => Preference::get($database, (int) $user['id']),
            'languages' => Preference::LANGUAGES,
        ]);
        return;
    }

    try {
        AuditLog::transaction($database, function () use (
            $database,
            $user,
            $language,
            $notifications
        ): void {
            Preference::save($database, (int) $user['id'], $language, $notifications);
            AuditLog::record(
                $database,
                (int) $user['id'],
                'account.preferences_updated',
                'utilisateur',
                (int) $user['id'],
                [
                    'langue' => $language,
                    'notifications' => $notifications ? 1 : 0,
                ]
            );
        });
    } catch (Throwable $exception) {
        Flight::app()->response()->status(422);
        renderPage('auth/preferences.php', 'Préférences', 'main', [
            'error' => 'Les préférences n’ont pas pu être enregistrées.',
            'preferences' => Preference::get($database, (int) $user['id']),
            'languages' => Preference::LANGUAGES,
        ]);
        return;
    }

    $GLOBALS['app_language'] = $language;
    unset($_SESSION['csrf_token']);
    $_SESSION['flash_message'] = tr('prefs.saved');
    Flight::redirect('/preferences');
});

Flight::route('GET /admin/gestionnaires', function () {
    requireRole(['administrateur']);
    $database = Flight::app()->get('db');

    renderPage('admin/managers.php', 'Gestion des gestionnaires', 'main', [
        'managers' => Utilisateur::managers($database),
    ]);
});

Flight::route('POST /admin/gestionnaires', function () {
    $actor = requireRole(['administrateur']);

    if (!validCsrfToken()) {
        Flight::app()->response()->status(400);
        renderPage('admin/managers.php', 'Gestion des gestionnaires', 'main', [
            'error' => 'Le formulaire a expiré. Veuillez réessayer.',
            'managers' => Utilisateur::managers(Flight::app()->get('db')),
        ]);
        return;
    }

    $name = $_POST['nom'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['mot_de_passe'] ?? '';
    $passwordConfirmation = $_POST['confirmation'] ?? '';

    if (
        !is_string($name)
        || !is_string($email)
        || !is_string($password)
        || !is_string($passwordConfirmation)
    ) {
        $error = 'Veuillez vérifier les informations saisies.';
    } elseif (trim($name) === '' || strlen(trim($name)) > 100) {
        $error = 'Le nom est obligatoire et ne peut pas dépasser 100 caractères.';
    } elseif (!filter_var(trim($email), FILTER_VALIDATE_EMAIL)) {
        $error = 'Veuillez saisir une adresse e-mail valide.';
    } elseif (strlen($password) < 8) {
        $error = 'Le mot de passe doit contenir au moins 8 caractères.';
    } elseif ($password !== $passwordConfirmation) {
        $error = 'Les mots de passe ne correspondent pas.';
    } else {
        $database = Flight::app()->get('db');
        $email = trim($email);

        if (Utilisateur::emailExists($database, $email)) {
            $error = 'Cette adresse e-mail est déjà utilisée.';
        } else {
            AuditLog::transaction($database, function () use (
                $database,
                $actor,
                $name,
                $email,
                $password
            ): void {
                $managerId = Utilisateur::createManager($database, trim($name), $email, $password);
                AuditLog::record(
                    $database,
                    (int) $actor['id'],
                    'account.manager_created',
                    'utilisateur',
                    $managerId
                );
            });
            $_SESSION['flash_message'] = 'Le compte gestionnaire a été créé.';
            Flight::redirect('/admin/gestionnaires');
            return;
        }
    }

    Flight::app()->response()->status(422);
    renderPage('admin/managers.php', 'Gestion des gestionnaires', 'main', [
        'error' => $error,
        'managers' => Utilisateur::managers(Flight::app()->get('db')),
        'name' => is_string($name) ? $name : '',
        'email' => is_string($email) ? $email : '',
    ]);
});

Flight::route('GET /admin/utilisateurs', function () {
    requireRole(['administrateur']);

    $search = $_GET['q'] ?? '';
    if (!is_string($search)) {
        $search = '';
    }
    $search = trim($search);
    $database = Flight::app()->get('db');

    renderPage('admin/users.php', 'Gestion des utilisateurs', 'main', [
        'users' => Utilisateur::users($database, $search),
        'search' => $search,
    ]);
});

Flight::route('POST /admin/utilisateurs', function () {
    $actor = requireRole(['administrateur']);

    $database = Flight::app()->get('db');
    $search = $_POST['q'] ?? '';
    if (!is_string($search)) {
        $search = '';
    }
    $search = trim($search);

    if (!validCsrfToken()) {
        Flight::app()->response()->status(400);
        renderPage('admin/users.php', 'Gestion des utilisateurs', 'main', [
            'error' => 'Le formulaire a expiré. Veuillez réessayer.',
            'users' => Utilisateur::users($database, $search),
            'search' => $search,
        ]);
        return;
    }

    $name = $_POST['nom'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['mot_de_passe'] ?? '';
    $passwordConfirmation = $_POST['confirmation'] ?? '';

    if (
        !is_string($name)
        || !is_string($email)
        || !is_string($password)
        || !is_string($passwordConfirmation)
    ) {
        $error = 'Veuillez vérifier les informations saisies.';
    } elseif (trim($name) === '' || strlen(trim($name)) > 100) {
        $error = 'Le nom est obligatoire et ne peut pas dépasser 100 caractères.';
    } elseif (!filter_var(trim($email), FILTER_VALIDATE_EMAIL)) {
        $error = 'Veuillez saisir une adresse e-mail valide.';
    } elseif (strlen($password) < 8) {
        $error = 'Le mot de passe doit contenir au moins 8 caractères.';
    } elseif ($password !== $passwordConfirmation) {
        $error = 'Les mots de passe ne correspondent pas.';
    } else {
        $name = trim($name);
        $email = trim($email);

        if (Utilisateur::emailExists($database, $email)) {
            $error = 'Cette adresse e-mail est déjà utilisée.';
        } else {
            AuditLog::transaction($database, function () use (
                $database,
                $actor,
                $name,
                $email,
                $password
            ): void {
                $userId = Utilisateur::createUser($database, $name, $email, $password);
                AuditLog::record(
                    $database,
                    (int) $actor['id'],
                    'account.user_created',
                    'utilisateur',
                    $userId
                );
            });
            $_SESSION['flash_message'] = 'Le compte utilisateur a été créé.';
            Flight::redirect('/admin/utilisateurs');
            return;
        }
    }

    Flight::app()->response()->status(422);
    renderPage('admin/users.php', 'Gestion des utilisateurs', 'main', [
        'error' => $error,
        'users' => Utilisateur::users($database, $search),
        'search' => $search,
        'name' => is_string($name) ? $name : '',
        'email' => is_string($email) ? $email : '',
    ]);
});

Flight::route('GET /admin/utilisateurs/@id', function ($id) {
    requireRole(['administrateur']);

    $userId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($userId === false) {
        Flight::app()->response()->status(404);
        renderNotFoundPage();
        return;
    }

    $user = Utilisateur::userById(Flight::app()->get('db'), $userId);
    if (!$user) {
        Flight::app()->response()->status(404);
        renderNotFoundPage();
        return;
    }

    renderPage('admin/edit_user.php', 'Modifier un utilisateur', 'main', [
        'account' => $user,
    ]);
});

Flight::route('POST /admin/utilisateurs/@id', function ($id) {
    $actor = requireRole(['administrateur']);

    $userId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($userId === false) {
        Flight::app()->response()->status(404);
        renderNotFoundPage();
        return;
    }

    $database = Flight::app()->get('db');
    $account = Utilisateur::userById($database, $userId);
    if (!$account) {
        Flight::app()->response()->status(404);
        renderNotFoundPage();
        return;
    }

    if (!validCsrfToken()) {
        Flight::app()->response()->status(400);
        renderPage('admin/edit_user.php', 'Modifier un utilisateur', 'main', [
            'error' => 'Le formulaire a expiré. Veuillez réessayer.',
            'account' => $account,
        ]);
        return;
    }

    $name = $_POST['nom'] ?? '';
    $email = $_POST['email'] ?? '';
    $role = $_POST['role'] ?? $account['role'];

    if (!is_string($name) || !is_string($email) || !is_string($role)) {
        $error = 'Veuillez vérifier les informations saisies.';
    } elseif (trim($name) === '' || strlen(trim($name)) > 100) {
        $error = 'Le nom est obligatoire et ne peut pas dépasser 100 caractères.';
    } elseif (!filter_var(trim($email), FILTER_VALIDATE_EMAIL)) {
        $error = 'Veuillez saisir une adresse e-mail valide.';
    } elseif (!in_array($role, Utilisateur::roles(), true)) {
        $error = 'Le rôle choisi est invalide.';
    } else {
        $name = trim($name);
        $email = trim($email);
        $roleChanged = $role !== $account['role'];

        if (Utilisateur::emailInUse($database, $email, $userId)) {
            $error = 'Cette adresse e-mail est déjà utilisée.';
        } elseif ($roleChanged && (int) $actor['id'] === $userId) {
            $error = 'Vous ne pouvez pas modifier votre propre rôle.';
        } else {
            $database->beginTransaction();

            try {
                Utilisateur::updateUser($database, $userId, $name, $email);
                Client::syncLinkedProfile($database, $userId, $name, $email);
                if ($roleChanged) {
                    Utilisateur::changeRole($database, $userId, $role, (int) $actor['id']);
                }
                AuditLog::record(
                    $database,
                    (int) $actor['id'],
                    'account.user_updated',
                    'utilisateur',
                    $userId,
                    ['fields' => array_values(array_filter([
                        $name !== $account['nom'] ? 'nom' : null,
                        $email !== $account['email'] ? 'email' : null,
                        $roleChanged ? 'role' : null,
                    ]))]
                );
                $database->commit();
            } catch (Throwable $exception) {
                if ($database->inTransaction()) {
                    $database->rollBack();
                }
                throw $exception;
            }

            $_SESSION['flash_message'] = 'Le compte a été modifié.';
            Flight::redirect('/admin/utilisateurs');
            return;
        }
    }

    Flight::app()->response()->status(422);
    renderPage('admin/edit_user.php', 'Modifier un utilisateur', 'main', [
        'error' => $error,
        'account' => [
            'id' => $userId,
            'nom' => is_string($name) ? $name : '',
            'email' => is_string($email) ? $email : '',
            'role' => is_string($role) ? $role : $account['role'],
        ],
    ]);
});

Flight::route('GET /dashboard', function () {
    $user = requireRole(['administrateur', 'gestionnaire']);
    $database = Flight::app()->get('db');

    try {
        $dashboardMetrics = [
            'clientCount' => Dashboard::clientCount($database),
            'ordersToday' => Dashboard::orderCountToday($database),
            'pendingOrders' => Dashboard::pendingOrderCount($database),
            'confirmedOrderValue' => Dashboard::confirmedOrderValue($database),
            'dailyOrders' => Dashboard::dailyOrderCounts($database),
            'dashboardAlerts' => Dashboard::alerts($database),
        ];
        $latestUsers = $user['role'] === 'administrateur'
            ? Utilisateur::latestUsers($database)
            : [];
    } catch (PDOException $exception) {
        error_log('Dashboard loading failed: ' . $exception->getMessage());
        http_response_code(500);
        Flight::app()->response()->status(500);
        renderPage('dashboard/index.php', 'Tableau de bord', 'main', [
            'dashboardError' => 'Le tableau de bord est temporairement indisponible. Réessayez plus tard.',
        ]);
        return;
    }

    renderPage('dashboard/index.php', 'Tableau de bord', 'main', [
        'clientCount' => $dashboardMetrics['clientCount'],
        'dashboardMetrics' => $dashboardMetrics,
        'dashboardAlerts' => $dashboardMetrics['dashboardAlerts'],
        'latestUsers' => $latestUsers,
    ]);
});

Flight::route('GET /admin', function () {
    requireRole(['administrateur']);
    Flight::redirect('/dashboard');
});

Flight::route('GET /gestion', function () {
    requireRole(['administrateur', 'gestionnaire']);
    echo 'Zone de gestion.';
});
