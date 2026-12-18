<?php

if (PHP_SAPI === 'cli-server') {
    $_SERVER['SCRIPT_NAME'] = '/index.php';
    $_SERVER['PHP_SELF'] = '/index.php';
}

require dirname(__DIR__) . '/vendor/autoload.php';

date_default_timezone_set('Indian/Antananarivo');

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();

$database = require dirname(__DIR__) . '/app/config/database.php';
Flight::set('db', $database);

require dirname(__DIR__) . '/app/models/Utilisateur.php';
require dirname(__DIR__) . '/app/models/AuditLog.php';
require dirname(__DIR__) . '/app/models/DateMetier.php';
require dirname(__DIR__) . '/app/models/PasswordReset.php';
require dirname(__DIR__) . '/app/models/Preference.php';
require dirname(__DIR__) . '/app/models/Client.php';
require dirname(__DIR__) . '/app/models/Categorie.php';
require dirname(__DIR__) . '/app/models/Produit.php';
require dirname(__DIR__) . '/app/models/Commande.php';
require dirname(__DIR__) . '/app/models/Paiement.php';
require dirname(__DIR__) . '/app/models/Email.php';
require dirname(__DIR__) . '/app/models/Dashboard.php';
require dirname(__DIR__) . '/app/controllers/auth_helpers.php';
require dirname(__DIR__) . '/app/controllers/auth.php';
require dirname(__DIR__) . '/app/controllers/password_reset.php';
require dirname(__DIR__) . '/app/controllers/clients.php';
require dirname(__DIR__) . '/app/controllers/catalogue.php';
require dirname(__DIR__) . '/app/controllers/commandes.php';
require dirname(__DIR__) . '/app/controllers/paiements.php';
require dirname(__DIR__) . '/app/controllers/emails.php';
require dirname(__DIR__) . '/api/Reponse.php';
require dirname(__DIR__) . '/api/DeprecationMiddleware.php';
require dirname(__DIR__) . '/api/ApiVersionDispatcher.php';
require dirname(__DIR__) . '/api/ApiController.php';
require dirname(__DIR__) . '/api/v1/CommandePresenterV1.php';
require dirname(__DIR__) . '/api/v1/CommandeControllerV1.php';
require dirname(__DIR__) . '/api/v2/CommandePresenterV2.php';
require dirname(__DIR__) . '/api/v2/CommandeControllerV2.php';
require dirname(__DIR__) . '/api/routes.php';

Flight::before('start', function (): void {
    Flight::response()->header('X-API-Version', '2');
});

Flight::map('notFound', function () {
    $url = (string) Flight::request()->url;
    if (str_starts_with($url, '/api/v2')) {
        Reponse::erreurV2('INTROUVABLE', 'Route introuvable', 404);
        return;
    }
    if (str_starts_with($url, '/api')) {
        Reponse::erreur('Route introuvable', 404);
        return;
    }
    renderNotFoundPage();
});

Flight::map('methodNotFound', function () {
    $url = (string) Flight::request()->url;
    if (str_starts_with($url, '/api/v2')) {
        Reponse::erreurV2('METHODE_NON_AUTORISEE', 'Méthode non autorisée', 405);
        return;
    }
    if (str_starts_with($url, '/api')) {
        Reponse::erreur('Méthode non autorisée', 405);
        return;
    }
    Flight::app()->response()->status(405);
    echo 'Méthode non autorisée.';
});

Flight::start();
