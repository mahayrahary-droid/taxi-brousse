<?php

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
require dirname(__DIR__) . '/app/models/CommandeModel.php';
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
require dirname(__DIR__) . '/api/routes.php';
require dirname(__DIR__) . '/api/v1/CommandeControllerV1.php';

Flight::map('notFound', function () {
    renderNotFoundPage();
});

Flight::start();
