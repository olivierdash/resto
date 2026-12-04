<?php

require __DIR__ . '/../vendor/autoload.php';

Flight::route('/', function () {
    echo 'Bienvenue au resto !';
});

Flight::start();