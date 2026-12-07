<?php

$database = new PDO('sqlite:' . dirname(__DIR__) . '/storage/taxi-brousse.sqlite');
$database->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$database->exec('PRAGMA foreign_keys = ON');

return $database;
