<?php

date_default_timezone_set('Indian/Antananarivo');

$database = new PDO('sqlite:' . dirname(__DIR__, 2) . '/database/taxi_brousse.sqlite');
$database->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$database->exec('PRAGMA foreign_keys = ON');
$database->exec('PRAGMA busy_timeout = 5000');

require __DIR__ . '/migrate.php';
migrateDatabase($database, dirname(__DIR__, 2) . '/database/schema.sql');

return $database;
