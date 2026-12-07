<?php

require __DIR__ . '/../vendor/autoload.php';

use flight\Session;
use flight\Engine;
use App\Middleware\RoleMiddleware;

Flight::register('twig', \Twig\Environment::class, [
    new \Twig\Loader\FilesystemLoader(__DIR__ . '/../app/views'),
    ['cache' => false]
]);

Flight::register('db', \PDO::class, [
    'sqlite:' . __DIR__ . '/../database.db'
], function ($pdo) {
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(\PDO::ATTR_DEFAULT_FETCH_MODE, \PDO::FETCH_ASSOC);
});

Flight::register('session', Session::class);

// Flight::route('/', function () {
//     echo Flight::twig()->render('accueil.twig', [
//         'titre' => 'Bienvenue au resto !'
//     ]);
// });

Flight::route('/', function () {
    $statuts = Flight::db()->query('SELECT * FROM status_commande')->fetchAll();
    echo Flight::twig()->render('accueil.twig', [
        'titre' => count($statuts) . ' statuts trouvés'
    ]);
});

Flight::start();