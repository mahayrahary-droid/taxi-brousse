<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_save_path(sys_get_temp_dir());
    session_start(['use_cookies' => 0]);
}

require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/app/config/migrate.php';
require dirname(__DIR__) . '/app/models/AuditLog.php';
require dirname(__DIR__) . '/app/models/DateMetier.php';
require dirname(__DIR__) . '/app/models/Utilisateur.php';
require dirname(__DIR__) . '/app/models/Client.php';
require dirname(__DIR__) . '/app/models/Categorie.php';
require dirname(__DIR__) . '/app/models/Produit.php';
require dirname(__DIR__) . '/app/models/Commande.php';
require dirname(__DIR__) . '/app/models/Paiement.php';
require dirname(__DIR__) . '/app/models/Email.php';
require dirname(__DIR__) . '/app/models/PasswordReset.php';
require dirname(__DIR__) . '/app/models/Preference.php';
require dirname(__DIR__) . '/app/controllers/auth_helpers.php';

date_default_timezone_set('Indian/Antananarivo');

$database = new PDO('sqlite::memory:');
$database->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$database->exec('PRAGMA foreign_keys = ON');
$schema = dirname(__DIR__) . '/database/schema.sql';
migrateDatabase($database, $schema);
migrateDatabase($database, $schema);
Flight::set('db', $database);

require dirname(__DIR__) . '/app/controllers/password_reset.php';
require dirname(__DIR__) . '/app/controllers/auth.php';

$routes = Flight::router()->getRoutes();
$resetRouteCounts = [];
foreach ($routes as $route) {
    if (in_array($route->pattern, ['/forgot-password', '/forgot-password/email', '/reset-password'], true)) {
        foreach (array_intersect($route->methods, ['GET', 'POST']) as $method) {
            $key = $method . ' ' . $route->pattern;
            $resetRouteCounts[$key] = ($resetRouteCounts[$key] ?? 0) + 1;
        }
    }
}
foreach ($resetRouteCounts as $routeName => $count) {
    if ($count !== 1) {
        throw new RuntimeException('La route de réinitialisation est dupliquée : ' . $routeName);
    }
}
$routeCallback = static function (string $method, string $pattern) use ($routes): callable {
    foreach ($routes as $route) {
        if ($route->pattern === $pattern && in_array($method, $route->methods, true)) {
            return $route->callback;
        }
    }
    throw new RuntimeException('Route introuvable : ' . $method . ' ' . $pattern);
};

$assert = static function (bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};

$callRoute = static function (
    callable $callback,
    array $get = [],
    array $post = [],
    array $session = [],
    string $uri = '/',
    ?string $ip = null
): array {
    static $requestNumber = 0;
    $requestNumber++;
    $_GET = $get;
    $_POST = $post;
    $_SESSION = $session;
    $_SERVER['REQUEST_URI'] = $uri;
    $_SERVER['REMOTE_ADDR'] = $ip ?? '192.0.2.' . (($requestNumber % 254) + 1);
    Flight::app()->response()->status(200);
    ob_start();
    $callback();
    $html = ob_get_clean();

    return [
        'html' => $html,
        'status' => Flight::app()->response()->status(),
        'session' => $_SESSION,
    ];
};

$requestReset = static function (string $email, string $csrf, ?string $ip = null) use ($callRoute, $routeCallback): array {
    $result = $callRoute(
        $routeCallback('POST', '/forgot-password'),
        [],
        ['csrf_token' => $csrf, 'email' => $email],
        ['csrf_token' => $csrf],
        '/forgot-password',
        $ip
    );
    return $result;
};

$userAId = Utilisateur::create($database, 'Alice', 'alice@example.test', 'old-password-A');
$userBId = Utilisateur::create($database, 'Bob', 'bob@example.test', 'old-password-B');
$userCId = Utilisateur::create($database, 'Chloé', 'chloe@example.test', 'old-password-C');
$userDId = Utilisateur::create($database, 'David', 'david@example.test', 'old-password-D');
$adminId = Utilisateur::create($database, 'Administrateur', 'admin@example.test', 'admin-password', 'administrateur');
$managerId = Utilisateur::create($database, 'Gestionnaire', 'manager@example.test', 'manager-password', 'gestionnaire');

// 1. Demande avec une adresse existante.
$existingRequest = $requestReset('alice@example.test', 'csrf-existing');
$assert($existingRequest['status'] === 200, 'A reset request for an existing account should return the confirmation page.');
$assert(
    str_contains($existingRequest['html'], 'Ouvrir le message')
    && !str_contains($existingRequest['html'], 'Démonstration locale'),
    'The confirmation page should offer access to the message without exposing a demo notice.'
);
$assert(
    !isset($existingRequest['session']['user_id']),
    'The reset request must remain available without signing in.'
);

$existingDemo = $existingRequest['session']['password_reset_demo'] ?? null;
$assert(is_array($existingDemo) && ($existingDemo['mode'] ?? '') === 'database', 'An existing account should create a database-backed simulated email.');
$realToken = (string) $existingDemo['token'];
$assert(strlen($realToken) === 64 && ctype_xdigit($realToken), 'The reset token should be generated from random_bytes().');
$realEmailId = (int) $existingDemo['email_id'];

$resetEmail = $database->prepare(
    'SELECT id, utilisateur_id, destinataire_email, sujet, contenu, type
     FROM emails WHERE id = :id'
);
$resetEmail->execute(['id' => $realEmailId]);
$resetEmail = $resetEmail->fetch(PDO::FETCH_ASSOC);
$assert($resetEmail !== false, 'The reset email should be stored in the simulated inbox.');
$assert((int) $resetEmail['utilisateur_id'] === $userAId, 'The reset email should belong to the requested account.');
$assert($resetEmail['destinataire_email'] === 'alice@example.test', 'The reset email should snapshot the account address.');
$assert($resetEmail['type'] === 'mot_de_passe', 'The reset email should reuse the existing password email type.');
$assert($resetEmail['sujet'] === Email::PASSWORD_RESET_SUBJECT, 'The reset email should use the reset subject.');
$assert(
    str_contains($resetEmail['contenu'], '30 minutes')
    && !str_contains($resetEmail['contenu'], '/reset-password?token='),
    'The stored email should explain the link validity without storing the reset URL.'
);
$assert(
    !str_contains($resetEmail['contenu'], $realToken),
    'The reset token must never be stored in clear text in the email table.'
);

// L'administrateur est informé de la demande, sans recevoir le jeton ni le message privé.
$adminNoticeStatement = $database->prepare(
    "SELECT sujet, contenu FROM emails
     WHERE utilisateur_id = :admin_id
       AND type = 'mot_de_passe'
       AND contenu LIKE :content"
);
$adminNoticeStatement->execute([
    'admin_id' => $adminId,
    'content' => '%alice@example.test%demandé la réinitialisation%',
]);
$adminNotice = $adminNoticeStatement->fetch(PDO::FETCH_ASSOC);
$assert($adminNotice !== false, 'The administrator should receive a reset-request notification.');
$assert(
    str_contains($adminNotice['contenu'], 'Alice')
    && str_contains($adminNotice['contenu'], 'a demandé la réinitialisation de son mot de passe')
    && !str_contains($adminNotice['contenu'], $realToken),
    'The administrator notification must be informative and must never contain the reset token.'
);
$assert(
    (int) $database->query(
        "SELECT COUNT(*) FROM emails
         WHERE utilisateur_id = $managerId
           AND type = 'mot_de_passe'
           AND contenu LIKE '%demandé la réinitialisation%'"
    )->fetchColumn() === 0,
    'Managers must not receive password reset-request notifications.'
);
$assert(
    Email::findVisible($database, ['id' => $adminId, 'role' => 'administrateur'], $realEmailId) === null,
    'The administrator must not access the user’s private reset email.'
);

$resetRow = $database->prepare(
    'SELECT * FROM password_resets WHERE email_id = :email_id'
);
$resetRow->execute(['email_id' => $realEmailId]);
$resetRow = $resetRow->fetch(PDO::FETCH_ASSOC);
$assert($resetRow !== false, 'The reset token hash should be stored.');
$assert((int) $resetRow['utilisateur_id'] === $userAId, 'The reset token should belong to the requested account.');
$assert($resetRow['token_hash'] === PasswordReset::hashToken($realToken), 'Only the token hash should be stored.');
$assert($resetRow['token_hash'] !== $realToken, 'The database must not contain the raw reset token.');
$assert($resetRow['date_utilisation'] === null, 'A new reset token should be unused.');
$createdAt = DateMetier::parse($resetRow['date_creation']);
$expiresAt = DateMetier::parse($resetRow['date_expiration']);
$assert(
    $createdAt !== null && $expiresAt !== null
    && $expiresAt->getTimestamp() - $createdAt->getTimestamp() === 1800,
    'The reset token should be valid for 30 minutes.'
);

// 2. Demande avec une adresse inexistante et absence de révélation.
$resetCountBeforeUnknown = (int) $database->query('SELECT COUNT(*) FROM password_resets')->fetchColumn();
$emailCountBeforeUnknown = (int) $database->query('SELECT COUNT(*) FROM emails')->fetchColumn();
$unknownRequest = $requestReset('ghost@example.test', 'csrf-unknown');
$assert($unknownRequest['status'] === 200, 'A reset request for an unknown address should return the same confirmation page.');
$assert($unknownRequest['html'] === $existingRequest['html'], 'The confirmation page must not reveal whether the account exists.');
$assert(
    (int) $database->query('SELECT COUNT(*) FROM password_resets')->fetchColumn() === $resetCountBeforeUnknown + 1
    && (int) $database->query('SELECT COUNT(*) FROM password_resets WHERE token_hash IS NOT NULL')->fetchColumn() === 1,
    'An unknown address may be rate-limited without creating a reset token.'
);
$assert(
    (int) $database->query('SELECT COUNT(*) FROM emails')->fetchColumn() === $emailCountBeforeUnknown,
    'An unknown address must not create a simulated email.'
);
$unknownDemo = $unknownRequest['session']['password_reset_demo'] ?? null;
$assert(is_array($unknownDemo) && ($unknownDemo['mode'] ?? '') === 'decoy', 'An unknown address should only receive a session-only decoy email.');
$assert(
    (int) $database->query(
        'SELECT COUNT(*) FROM password_resets WHERE token_hash = ' . $database->quote(PasswordReset::hashToken((string) $unknownDemo['token']))
    )->fetchColumn() === 0,
    'The decoy token must not exist in the database.'
);

// 3. Consultation de l'e-mail simulé sans connexion.
$emailView = $callRoute(
    $routeCallback('GET', '/forgot-password/email'),
    [],
    [],
    $existingRequest['session'],
    '/forgot-password/email'
);
$assert($emailView['status'] === 200, 'The simulated email consultation should be available without signing in.');
$assert(!isset($emailView['session']['user_id']), 'The consultation must not require an authenticated session.');
$assert(
    str_contains($emailView['html'], Email::PASSWORD_RESET_SUBJECT)
    && str_contains($emailView['html'], 'Choisir un nouveau mot de passe')
    && !str_contains($emailView['html'], 'Démonstration locale'),
    'The consultation should display the reset message with a clear action and no demo notice.'
);
$assert(
    str_contains($emailView['html'], '/reset-password?token=' . $realToken),
    'The simulated email should contain the reset link.'
);

$decoyEmailView = $callRoute(
    $routeCallback('GET', '/forgot-password/email'),
    [],
    [],
    $unknownRequest['session'],
    '/forgot-password/email'
);
$assert(
    str_contains($decoyEmailView['html'], Email::PASSWORD_RESET_SUBJECT)
    && str_contains($decoyEmailView['html'], '/reset-password?token='),
    'The unknown-address path should render the same kind of simulated email.'
);
$assert(
    !str_contains($decoyEmailView['html'], $realToken),
    'The unknown-address consultation must not expose another account token.'
);

// 4. Jeton valide.
$validForm = $callRoute(
    $routeCallback('GET', '/reset-password'),
    ['token' => $realToken],
    [],
    [],
    '/reset-password?token=' . $realToken
);
$assert($validForm['status'] === 200, 'A valid reset token should open the reset form.');
$assert(
    str_contains($validForm['html'], 'Choisissez un nouveau mot de passe')
    && str_contains($validForm['html'], 'name="token"'),
    'The valid reset form should ask for a new password and keep the token in the form.'
);
$assert(PasswordReset::status($database, $realToken)['status'] === 'valid', 'Opening the form must not consume the token.');

// 5. Refus d'un mot de passe invalide et protection CSRF.
$shortPassword = $callRoute(
    $routeCallback('POST', '/reset-password'),
    [],
    [
        'csrf_token' => 'csrf-reset',
        'token' => $realToken,
        'nouveau_mot_de_passe' => 'court',
        'confirmation_mot_de_passe' => 'court',
    ],
    ['csrf_token' => 'csrf-reset'],
    '/reset-password'
);
$assert($shortPassword['status'] === 422, 'A too-short password should be rejected.');
$assert(str_contains($shortPassword['html'], 'au moins 8 caractères'), 'The short-password error should be understandable.');
$assert(Utilisateur::passwordMatches($database, $userAId, 'old-password-A'), 'A rejected password must not change the account password.');
$assert(PasswordReset::status($database, $realToken)['status'] === 'valid', 'A validation error must not consume the reset token.');

$mismatch = $callRoute(
    $routeCallback('POST', '/reset-password'),
    [],
    [
        'csrf_token' => 'csrf-reset',
        'token' => $realToken,
        'nouveau_mot_de_passe' => 'new-password-A',
        'confirmation_mot_de_passe' => 'different-password',
    ],
    ['csrf_token' => 'csrf-reset'],
    '/reset-password'
);
$assert($mismatch['status'] === 422, 'A password mismatch should be rejected.');
$assert(Utilisateur::passwordMatches($database, $userAId, 'old-password-A'), 'A mismatch must not change the account password.');

$missingCsrf = $callRoute(
    $routeCallback('POST', '/reset-password'),
    [],
    [
        'token' => $realToken,
        'nouveau_mot_de_passe' => 'new-password-A',
        'confirmation_mot_de_passe' => 'new-password-A',
    ],
    ['csrf_token' => 'csrf-reset'],
    '/reset-password'
);
$assert($missingCsrf['status'] === 400, 'The reset form must reject a missing CSRF token.');
$assert(Utilisateur::passwordMatches($database, $userAId, 'old-password-A'), 'A CSRF failure must not change the account password.');
$assert(PasswordReset::status($database, $realToken)['status'] === 'valid', 'A CSRF failure must not consume the reset token.');

$forgotMissingCsrf = $callRoute(
    $routeCallback('POST', '/forgot-password'),
    [],
    ['email' => 'alice@example.test'],
    ['csrf_token' => 'csrf-existing'],
    '/forgot-password'
);
$assert($forgotMissingCsrf['status'] === 400, 'The forgot-password form must reject a missing CSRF token.');
$assert(
    (int) $database->query('SELECT COUNT(*) FROM password_resets')->fetchColumn() === $resetCountBeforeUnknown + 1,
    'A CSRF failure must not create a reset token.'
);

// 6. Réinitialisation réussie.
$resetSuccess = $callRoute(
    $routeCallback('POST', '/reset-password'),
    [],
    [
        'csrf_token' => 'csrf-reset',
        'token' => $realToken,
        'nouveau_mot_de_passe' => 'new-password-A',
        'confirmation_mot_de_passe' => 'new-password-A',
    ],
    ['csrf_token' => 'csrf-reset'],
    '/reset-password'
);
$assert(
    Utilisateur::passwordMatches($database, $userAId, 'new-password-A'),
    'A valid reset should save the new password with the existing hashing mechanism.'
);
$assert(!Utilisateur::passwordMatches($database, $userAId, 'old-password-A'), 'The old password should no longer work.');
$assert(PasswordReset::status($database, $realToken)['status'] === 'used', 'A successful reset should invalidate the token.');
$assert(!isset($resetSuccess['session']['password_reset_demo']), 'The demo email reference should be cleared after a successful reset.');
$assert(
    ($resetSuccess['session']['flash_message'] ?? '') === 'Votre mot de passe a été réinitialisé. Vous pouvez vous connecter.',
    'A successful reset should prepare a login confirmation message.'
);
$loginPage = $callRoute(
    $routeCallback('GET', '/login'),
    [],
    [],
    ['flash_message' => 'Votre mot de passe a été réinitialisé. Vous pouvez vous connecter.'],
    '/login'
);
$assert(
    str_contains($loginPage['html'], 'Votre mot de passe a été réinitialisé. Vous pouvez vous connecter.'),
    'The login page should display the reset confirmation message.'
);

// 7. Jeton déjà utilisé.
$reusedToken = $callRoute(
    $routeCallback('GET', '/reset-password'),
    ['token' => $realToken],
    [],
    [],
    '/reset-password?token=' . $realToken
);
$assert($reusedToken['status'] === 410, 'A used token must be refused.');
$assert(str_contains($reusedToken['html'], 'déjà été utilisé'), 'A used token should produce an understandable message.');

$reusedTokenPost = $callRoute(
    $routeCallback('POST', '/reset-password'),
    [],
    [
        'csrf_token' => 'csrf-reset',
        'token' => $realToken,
        'nouveau_mot_de_passe' => 'another-password-A',
        'confirmation_mot_de_passe' => 'another-password-A',
    ],
    ['csrf_token' => 'csrf-reset'],
    '/reset-password'
);
$assert($reusedTokenPost['status'] === 410, 'Posting a used token must be refused.');
$assert(
    Utilisateur::passwordMatches($database, $userAId, 'new-password-A')
    && !Utilisateur::passwordMatches($database, $userAId, 'another-password-A'),
    'A used token must not reset the password again.'
);

// 8. Jeton expiré.
$expiredRequest = $requestReset('chloe@example.test', 'csrf-expired');
$expiredToken = (string) $expiredRequest['session']['password_reset_demo']['token'];
$database->prepare(
    'UPDATE password_resets SET date_expiration = :expiration WHERE utilisateur_id = :user_id'
)->execute([
    'expiration' => DateMetier::now()->modify('-1 minute')->format('Y-m-d H:i:s'),
    'user_id' => $userCId,
]);
$expiredView = $callRoute(
    $routeCallback('GET', '/reset-password'),
    ['token' => $expiredToken],
    [],
    [],
    '/reset-password?token=' . $expiredToken
);
$assert($expiredView['status'] === 410, 'An expired token must be refused.');
$assert(str_contains($expiredView['html'], 'expiré'), 'An expired token should produce an understandable message.');
$expiredPost = $callRoute(
    $routeCallback('POST', '/reset-password'),
    [],
    [
        'csrf_token' => 'csrf-expired',
        'token' => $expiredToken,
        'nouveau_mot_de_passe' => 'new-password-C',
        'confirmation_mot_de_passe' => 'new-password-C',
    ],
    ['csrf_token' => 'csrf-expired'],
    '/reset-password'
);
$assert($expiredPost['status'] === 410, 'Posting an expired token must be refused.');
$assert(Utilisateur::passwordMatches($database, $userCId, 'old-password-C'), 'An expired token must not change the password.');

// 9. Limitation par adresse et par IP avec une réponse générique.
$rateTestIp = '198.51.100.44';
$firstRateRequest = $requestReset('david@example.test', 'csrf-rate-1', $rateTestIp);
$secondRateRequest = $requestReset('david@example.test', 'csrf-rate-2', $rateTestIp);
$thirdRateRequest = $requestReset('david@example.test', 'csrf-rate-3', $rateTestIp);
$fourthRateRequest = $requestReset('david@example.test', 'csrf-rate-4', $rateTestIp);
$assert($firstRateRequest['status'] === 200 && $secondRateRequest['status'] === 200, 'Requests below the per-address limit should be accepted.');
$assert($thirdRateRequest['status'] === 200 && $fourthRateRequest['status'] === 200, 'Limited requests must still display the generic confirmation.');
$assert(
    $firstRateRequest['html'] === $fourthRateRequest['html']
    && (int) $database->query("SELECT COUNT(*) FROM emails WHERE utilisateur_id = $userDId AND type = 'mot_de_passe'")->fetchColumn() === 3,
    'The fourth request must be limited without changing the visible response or creating another email.'
);

for ($attempt = 1; $attempt <= PasswordReset::MAX_REQUESTS_PER_IP; $attempt++) {
    PasswordReset::recordAttempt(
        $database,
        'different-' . $attempt . '@example.test',
        '198.51.100.99',
        DateMetier::now()
    );
}
$assert(
    !PasswordReset::canRequest($database, 'another@example.test', '198.51.100.99'),
    'The per-IP limit must block requests for other addresses from the same IP.'
);

// 10. Le changement de mot de passe depuis le profil continue de fonctionner.
$profileRoute = $routeCallback('POST', '/profile');
$profileResult = $callRoute(
    $profileRoute,
    [],
    [
        'csrf_token' => 'csrf-profile',
        'nom' => 'Bob',
        'email' => 'bob@example.test',
        'mot_de_passe_actuel' => 'old-password-B',
        'nouveau_mot_de_passe' => 'profile-password-B',
        'confirmation_mot_de_passe' => 'profile-password-B',
    ],
    ['csrf_token' => 'csrf-profile', 'user_id' => $userBId],
    '/profile'
);
$assert(
    Utilisateur::passwordMatches($database, $userBId, 'profile-password-B'),
    'The existing profile password change must still work alongside the reset feature.'
);
$assert(
    ($profileResult['session']['flash_message'] ?? '') === 'Votre profil a été mis à jour.',
    'The profile password change should keep its existing confirmation message.'
);

// 11. Aucun jeton ni mot de passe en clair dans les messages simulés.
$allEmailContents = implode(
    "\n",
    $database->query('SELECT sujet || char(10) || contenu FROM emails')->fetchAll(PDO::FETCH_COLUMN)
);
$assert(!str_contains($allEmailContents, $realToken), 'The reset token must not appear in stored emails.');
$assert(!str_contains($allEmailContents, $expiredToken), 'No reset token must appear in stored emails.');
$assert(
    !str_contains($allEmailContents, 'new-password-A')
    && !str_contains($allEmailContents, 'profile-password-B'),
    'Passwords must never appear in simulated email messages.'
);

// 12. La migration reste idempotente et conserve les jetons.
$resetCountBeforeMigration = (int) $database->query('SELECT COUNT(*) FROM password_resets')->fetchColumn();
migrateDatabase($database, $schema);
$assert(
    (int) $database->query('SELECT COUNT(*) FROM password_resets')->fetchColumn() === $resetCountBeforeMigration,
    'Repeating the migration must preserve password reset rows.'
);
$assert(
    $database->query('PRAGMA foreign_key_check')->fetch(PDO::FETCH_ASSOC) === false,
    'Password reset relations must pass the foreign-key check.'
);

$legacyDatabase = new PDO('sqlite::memory:');
$legacyDatabase->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$legacyDatabase->exec('CREATE TABLE utilisateurs (id INTEGER PRIMARY KEY, email TEXT NOT NULL UNIQUE)');
$legacyDatabase->exec(
    "INSERT INTO utilisateurs (id, email) VALUES (41, 'legacy@example.test')"
);
$legacyDatabase->exec(
    'CREATE TABLE password_resets (
        id INTEGER PRIMARY KEY,
        email TEXT NOT NULL,
        token_hash TEXT,
        expires_at TEXT,
        used_at TEXT,
        requested_ip TEXT,
        created_at TEXT NOT NULL
    )'
);
$legacyDatabase->exec(
    "INSERT INTO password_resets
        (id, email, token_hash, expires_at, used_at, requested_ip, created_at)
     VALUES (7, 'legacy@example.test', 'legacy-hash', '2025-01-01 10:30:00', NULL,
             '203.0.113.4', '2025-01-01 10:00:00')"
);
migratePasswordResetTable($legacyDatabase);
$legacyRow = $legacyDatabase->query('SELECT * FROM password_resets WHERE id = 7')->fetch(PDO::FETCH_ASSOC);
$assert(
    $legacyRow['utilisateur_id'] === 41
    && $legacyRow['token_hash'] === 'legacy-hash'
    && $legacyRow['date_expiration'] === '2025-01-01 10:30:00'
    && $legacyRow['date_creation'] === '2025-01-01 10:00:00'
    && $legacyRow['requested_ip'] === '203.0.113.4',
    'Migrating the previous email/IP reset layout must preserve its history and token metadata.'
);
migratePasswordResetTable($legacyDatabase);
$assert(
    (int) $legacyDatabase->query('SELECT COUNT(*) FROM password_resets')->fetchColumn() === 1,
    'The legacy reset table migration must be idempotent.'
);

$adminLegacyDatabase = new PDO('sqlite::memory:');
$adminLegacyDatabase->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$adminLegacyDatabase->exec('CREATE TABLE utilisateurs (id INTEGER PRIMARY KEY, email TEXT NOT NULL UNIQUE)');
$adminLegacyDatabase->exec("INSERT INTO utilisateurs (id, email) VALUES (52, 'admin-legacy@example.test')");
$adminLegacyDatabase->exec('CREATE TABLE emails (id INTEGER PRIMARY KEY)');
$adminLegacyDatabase->exec(
    'CREATE TABLE password_resets (
        id INTEGER PRIMARY KEY,
        utilisateur_id INTEGER NOT NULL,
        token_hash TEXT NOT NULL UNIQUE,
        email_id INTEGER,
        date_creation TEXT NOT NULL,
        date_expiration TEXT NOT NULL,
        date_utilisation TEXT
    )'
);
$adminLegacyDatabase->exec(
    "INSERT INTO password_resets
        (id, utilisateur_id, token_hash, email_id, date_creation, date_expiration, date_utilisation)
     VALUES (9, 52, 'admin-legacy-hash', NULL, '2025-02-01 09:00:00',
             '2025-02-01 09:30:00', '2025-02-01 09:05:00')"
);
migratePasswordResetTable($adminLegacyDatabase);
$adminLegacyRow = $adminLegacyDatabase->query('SELECT * FROM password_resets WHERE id = 9')->fetch(PDO::FETCH_ASSOC);
$assert(
    $adminLegacyRow['email'] === 'admin-legacy@example.test'
    && $adminLegacyRow['token_hash'] === 'admin-legacy-hash'
    && $adminLegacyRow['date_utilisation'] === '2025-02-01 09:05:00',
    'Migrating the previous simulated-email reset layout must preserve its token and timestamps.'
);

session_write_close();

echo "Password reset checks passed.\n";
