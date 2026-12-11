<?php

require dirname(__DIR__) . '/app/models/AuditLog.php';
require dirname(__DIR__) . '/app/models/DateMetier.php';
require dirname(__DIR__) . '/app/models/Utilisateur.php';
require dirname(__DIR__) . '/app/models/PasswordReset.php';
require dirname(__DIR__) . '/app/models/Commande.php';

date_default_timezone_set('Indian/Antananarivo');

$database = new PDO('sqlite::memory:');
$database->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$database->exec('PRAGMA foreign_keys = ON');
$database->exec(file_get_contents(dirname(__DIR__) . '/database/schema.sql'));

$assert = static function (bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};

$assertThrows = static function (callable $operation, string $expectedMessage): void {
    try {
        $operation();
    } catch (DomainException $exception) {
        if (!str_contains($exception->getMessage(), $expectedMessage)) {
            throw new RuntimeException(
                'Message inattendu : ' . $exception->getMessage()
            );
        }

        return;
    }

    throw new RuntimeException('Une exception était attendue.');
};

$adminId = Utilisateur::create($database, 'Admin Test', 'admin@example.test', 'Secret123!', 'administrateur');
$aliceId = Utilisateur::create($database, 'Alice Test', 'alice@example.test', 'Secret123!');
$bobId = Utilisateur::create($database, 'Bob Test', 'bob@example.test', 'Secret123!');

$first = PasswordReset::request($database, 'alice@example.test', '10.0.0.1');
$assert($first['accepted'] === true, 'La demande connue doit être acceptée.');
$assert($first['rate_limited'] === false, 'La première demande ne doit pas être limitée.');
$assert(is_string($first['token']) && $first['token'] !== '', 'Un jeton doit être généré.');
$assert(
    PasswordReset::validate($database, $first['token'])['status'] === 'valid',
    'Le jeton doit être valide avant consommation.'
);

$unknown = PasswordReset::request($database, 'inconnu@example.test', '10.0.0.2');
$assert($unknown['accepted'] === true, 'La demande inconnue doit être acceptée.');
$assert($unknown['token'] === null, 'Aucun jeton ne doit être émis pour une adresse inconnue.');
$assert($unknown['rate_limited'] === false, 'La demande inconnue ne doit pas être limitée.');
$assert(PasswordReset::GENERIC_NOTICE !== '', 'Le message générique doit être défini.');

$newPassword = 'NouveauSecret123!';
$resetUserId = PasswordReset::consume($database, $first['token'], $newPassword);
$assert($resetUserId === $aliceId, 'Le jeton doit être rattaché au bon compte.');
$assert(
    Utilisateur::passwordMatches($database, $aliceId, $newPassword),
    'Le mot de passe doit être remplacé.'
);
$assert(
    PasswordReset::validate($database, $first['token'])['status'] === 'used',
    'Le jeton consommé doit être marqué comme utilisé.'
);
$assertThrows(
    static fn () => PasswordReset::consume($database, $first['token'], 'AutreSecret123!'),
    'déjà été utilisé'
);

$second = PasswordReset::request($database, 'alice@example.test', '10.0.0.1');
$assert(is_string($second['token']), 'Un nouveau jeton doit être émis.');
$database->prepare(
    'UPDATE password_resets SET expires_at = :expires_at WHERE token_hash = :token_hash'
)->execute([
    'expires_at' => '2000-01-01 00:00:00',
    'token_hash' => hash('sha256', $second['token']),
]);
$assert(
    PasswordReset::validate($database, $second['token'])['status'] === 'expired',
    'Le jeton expiré doit être identifié.'
);
$assertThrows(
    static fn () => PasswordReset::consume($database, $second['token'], 'AutreSecret123!'),
    'expiré'
);
$assertThrows(
    static fn () => PasswordReset::consume($database, 'jeton-inexistant', 'AutreSecret123!'),
    'invalide'
);

for ($attempt = 1; $attempt <= PasswordReset::MAX_REQUESTS; $attempt++) {
    $result = PasswordReset::request($database, 'bob@example.test', '10.0.0.4');
    $assert($result['rate_limited'] === false, 'Les demandes sous la limite doivent passer.');
}
$limited = PasswordReset::request($database, 'bob@example.test', '10.0.0.4');
$assert($limited['accepted'] === true, 'La demande limitée reste acceptée côté interface.');
$assert($limited['rate_limited'] === true, 'La demande au-delà de la limite doit être bloquée.');
$assert($limited['token'] === null, 'Aucun jeton ne doit être émis au-delà de la limite.');
$count = (int) $database->query(
    "SELECT COUNT(*) FROM password_resets WHERE email = 'bob@example.test'"
)->fetchColumn();
$assert($count === PasswordReset::MAX_REQUESTS, 'La demande limitée ne doit pas être enregistrée.');

$audit = AuditLog::paginate($database, 1, ['action' => 'account.password_reset']);
$assert($audit['total'] === 1, 'La réinitialisation doit être journalisée.');
$assert(
    (int) $audit['entries'][0]['entity_id'] === $aliceId,
    'Le journal doit cibler le compte réinitialisé.'
);
$encoded = json_encode($audit['entries'][0]['details']);
$assert(!str_contains($encoded, $newPassword), 'Le journal ne doit jamais contenir le mot de passe.');

$assert(
    Utilisateur::changeRole($database, $bobId, 'gestionnaire', $adminId) === true,
    'Le changement de rôle doit être appliqué.'
);
$assert(
    Utilisateur::findById($database, $bobId)['role'] === 'gestionnaire',
    'Le rôle doit être mis à jour.'
);
$assert(
    Utilisateur::changeRole($database, $bobId, 'gestionnaire', $adminId) === false,
    'Un rôle identique ne doit pas être journalisé.'
);

$roleAudit = AuditLog::paginate($database, 1, [
    'action' => 'account.role_changed',
    'actor' => $adminId,
]);
$assert($roleAudit['total'] === 1, 'Le changement de rôle doit être journalisé.');
$assert(
    $roleAudit['entries'][0]['details'] === ['from' => 'utilisateur', 'to' => 'gestionnaire'],
    'Le journal doit contenir l’ancien et le nouveau rôle.'
);

$today = DateMetier::nowForDatabase();
$dateAudit = AuditLog::paginate($database, 1, ['date' => substr($today, 0, 10)]);
$assert($dateAudit['total'] >= 2, 'Le filtre par date doit retrouver les événements du jour.');

$history = Commande::statusHistory($database, 4242);
$assert($history === [], 'Un historique vide doit être retourné sans erreur.');

echo "Tests de réinitialisation de mot de passe et du journal : OK\n";
