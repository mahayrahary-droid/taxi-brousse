<?php

$database = new PDO('sqlite:' . dirname(__DIR__, 2) . '/database/taxi_brousse.sqlite');
$database->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$database->exec('PRAGMA foreign_keys = ON');
$database->exec(file_get_contents(dirname(__DIR__, 2) . '/database/schema.sql'));

return $database;
