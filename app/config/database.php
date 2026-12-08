<?php

$database = new PDO('sqlite:' . dirname(__DIR__, 2) . '/database/taxi_brousse.sqlite');
$database->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$database->exec('PRAGMA foreign_keys = ON');

require __DIR__ . '/migrate.php';
migrateDatabase($database, dirname(__DIR__, 2) . '/database/schema.sql');

return $database;
