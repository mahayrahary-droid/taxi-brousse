<?php

require dirname(__DIR__) . '/vendor/autoload.php';

$database = require dirname(__DIR__) . '/config/database.php';
Flight::set('db', $database);

Flight::route('/', function () {
    echo 'TaxiBrousse Manager';
});

Flight::start();
