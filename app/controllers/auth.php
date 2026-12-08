<?php

Flight::route('GET /', function () {
    $user = currentUser();
    $csrfToken = $user ? csrfToken() : '';
    require dirname(__DIR__) . '/views/layouts/home.php';
});

Flight::route('GET /register', function () {
    $error = '';
    $csrfToken = csrfToken();
    require dirname(__DIR__) . '/views/auth/register.php';
});

Flight::route('POST /register', function () {
    $error = '';
    $csrfToken = csrfToken();

    if (!validCsrfToken()) {
        Flight::app()->response()->status(400);
        $error = 'Le formulaire a expiré. Veuillez réessayer.';
        require dirname(__DIR__) . '/views/auth/register.php';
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
            Flight::redirect('/dashboard');
            return;
        }
    }

    require dirname(__DIR__) . '/views/auth/register.php';
});

Flight::route('GET /login', function () {
    $error = '';
    $csrfToken = csrfToken();
    require dirname(__DIR__) . '/views/auth/login.php';
});

Flight::route('POST /login', function () {
    $error = '';
    $csrfToken = csrfToken();

    if (!validCsrfToken()) {
        Flight::app()->response()->status(400);
        $error = 'Le formulaire a expiré. Veuillez réessayer.';
        require dirname(__DIR__) . '/views/auth/login.php';
        return;
    }

    $email = $_POST['email'] ?? '';
    $password = $_POST['mot_de_passe'] ?? '';

    if (!is_string($email) || !is_string($password)) {
        $error = 'Adresse e-mail ou mot de passe incorrect.';
        require dirname(__DIR__) . '/views/auth/login.php';
        return;
    }

    $email = trim($email);
    $database = Flight::app()->get('db');
    $user = Utilisateur::findByEmail($database, $email);

    if (!$user || !password_verify($password, $user['mot_de_passe'])) {
        $error = 'Adresse e-mail ou mot de passe incorrect.';
        require dirname(__DIR__) . '/views/auth/login.php';
        return;
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    Flight::redirect('/dashboard');
});

Flight::route('POST /logout', function () {
    if (!validCsrfToken()) {
        Flight::app()->response()->status(400);
        echo 'Le formulaire a expiré. Veuillez réessayer.';
        return;
    }

    $_SESSION = [];
    session_destroy();
    Flight::redirect('/');
});

Flight::route('GET /dashboard', function () {
    $user = requireLogin();
    require dirname(__DIR__) . '/views/dashboard/index.php';
});

Flight::route('GET /admin', function () {
    requireRole(['administrateur']);
    echo 'Zone administrateur.';
});

Flight::route('GET /gestion', function () {
    requireRole(['administrateur', 'gestionnaire']);
    echo 'Zone de gestion.';
});
