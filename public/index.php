<?php

require __DIR__ . '/../vendor/autoload.php';

Flight::register('twig', \Twig\Environment::class, [
    new \Twig\Loader\FilesystemLoader(__DIR__ . '/../app/views'),
    ['cache' => false]
]);

Flight::route('/', function () {
    echo Flight::twig()->render('accueil.twig', [
        'titre' => 'Bienvenue au resto !'
    ]);
});

Flight::start();