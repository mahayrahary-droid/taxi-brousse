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
            $_SESSION['user_id'] = Utilisateur::create(
                $database,
                trim($name),
                $email,
                $password
            );
            session_regenerate_id(true);
            $_SESSION['flash_message'] = 'Votre compte a été créé.';
            Flight::redirect('/dashboard');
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

    if (!$user || !password_verify($password, $user['mot_de_passe'])) {
        renderPage('auth/login.php', 'Connexion', 'auth', [
            'error' => 'Adresse e-mail ou mot de passe incorrect.',
        ]);
        return;
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['flash_message'] = 'Connexion réussie.';
    Flight::redirect('/dashboard');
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

Flight::route('GET /dashboard', function () {
    $user = requireLogin();
    $userCounts = [];
    if ($user['role'] === 'administrateur') {
        $database = Flight::app()->get('db');
        $userCounts = Utilisateur::countByRole($database);
        $latestUsers = Utilisateur::latestUsers($database);
    } else {
        $latestUsers = [];
    }

    renderPage('dashboard/index.php', 'Tableau de bord', 'main', [
        'userCounts' => $userCounts,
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
