<?php

if (!function_exists('pcntl_fork')) {
    throw new RuntimeException('Ce test demande l’extension PHP pcntl.');
}

require dirname(__DIR__) . '/app/models/DateMetier.php';
require dirname(__DIR__) . '/app/models/AuditLog.php';
require dirname(__DIR__) . '/app/models/Categorie.php';
require dirname(__DIR__) . '/app/models/Produit.php';
require dirname(__DIR__) . '/app/models/Commande.php';
require dirname(__DIR__) . '/app/models/Paiement.php';

date_default_timezone_set('Indian/Antananarivo');

$databasePath = tempnam(sys_get_temp_dir(), 'taxi-brousse-payment-');
$assert = static function (bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};

$connect = static function () use ($databasePath): PDO {
    $database = new PDO('sqlite:' . $databasePath);
    $database->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $database->exec('PRAGMA foreign_keys = ON');
    $database->exec('PRAGMA busy_timeout = 5000');
    return $database;
};

$runTwoWorkers = static function (callable $work): array {
    $children = [];
    for ($index = 0; $index < 2; $index++) {
        $pid = pcntl_fork();
        if ($pid === -1) {
            throw new RuntimeException('Impossible de démarrer le test concurrent.');
        }
        if ($pid === 0) {
            try {
                $work();
                exit(0);
            } catch (DomainException) {
                exit(10);
            } catch (Throwable $exception) {
                fwrite(STDERR, $exception->getMessage() . PHP_EOL);
                exit(20);
            }
        }
        $children[] = $pid;
    }

    $results = [];
    foreach ($children as $pid) {
        pcntl_waitpid($pid, $status);
        $results[] = pcntl_wifexited($status) ? pcntl_wexitstatus($status) : 99;
    }
    sort($results);
    return $results;
};

try {
    $database = $connect();
    $database->exec(file_get_contents(dirname(__DIR__) . '/database/schema.sql'));
    $database->exec(
        "INSERT INTO utilisateurs (nom, email, mot_de_passe, role)
         VALUES ('Gestionnaire test', 'manager@example.test', 'hash', 'gestionnaire')"
    );
    $managerId = (int) $database->lastInsertId();
    $database->exec("INSERT INTO clients (nom, telephone) VALUES ('Client test', '0340000000')");
    $clientId = (int) $database->lastInsertId();
    $categoryId = Categorie::create($database, 'Départs concurrence');
    $productId = Produit::create($database, [
        'categorie_id' => $categoryId,
        'nom' => 'Départ partagé',
        'description' => '',
        'prix' => 10000,
        'date_depart' => DateMetier::now()->modify('+3 days')->format('Y-m-d H:i:s'),
        'places_totales' => 1,
        'actif' => 1,
    ]);
    $database = null;

    $reservationResults = $runTwoWorkers(static function () use ($connect, $productId, $clientId): void {
        Commande::createWithLines($connect(), $clientId, [[
            'produit_id' => $productId,
            'quantite' => 1,
            'places' => [1],
        ]]);
    });
    $assert($reservationResults === [0, 10], 'Two simultaneous reservations for one seat must have exactly one winner.');

    $database = $connect();
    $orderId = (int) $database->query('SELECT id FROM commandes')->fetchColumn();
    $seatCount = (int) $database->query('SELECT COUNT(*) FROM places_reservees WHERE active = 1')->fetchColumn();
    $assert($seatCount === 1, 'The concurrent reservation must leave one active seat assignment.');
    $database = null;

    $paymentResults = $runTwoWorkers(static function () use ($connect, $orderId, $managerId): void {
        Paiement::register($connect(), $orderId, $managerId);
    });
    $assert($paymentResults === [0, 10], 'Two simultaneous payment registrations must have exactly one winner.');

    $database = $connect();
    $paymentCount = (int) $database->query('SELECT COUNT(*) FROM paiements')->fetchColumn();
    $assert($paymentCount === 1, 'Concurrent attempts must never create duplicate payments.');
    $assert($database->query('PRAGMA foreign_key_check')->fetch(PDO::FETCH_ASSOC) === false, 'The test database must pass its foreign-key check.');
    $database = null;

    echo "Concurrent reservation and payment checks passed.\n";
} finally {
    if (is_string($databasePath) && is_file($databasePath)) {
        unlink($databasePath);
    }
}
