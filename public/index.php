<?php

require __DIR__ . '/../vendor/autoload.php';

Flight::set('flight.handle_errors', false); // temporaire : montre les vraies erreurs

use flight\Session;
use App\Middleware\RoleMiddleware;
use App\Controllers\PlatsController;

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

Flight::route('GET /',        [PlatsController::class, 'index']);
Flight::route('POST /plats', [PlatsController::class, 'ajouter']);

Flight::route('GET /connexion', function () {
    echo Flight::twig()->render('utilisateur/sign-in.twig', [
        'erreur' => ''
    ]);
});

Flight::route('POST /connexion', [\App\Controllers\utilisateurController::class, 'connecter']);

// Pages provisoires, pour tester la redirection (remplacées plus tard)
Flight::route('GET /employe', function () {
    echo Flight::twig()->render('accueil.twig', ['titre' => 'Espace employé']);
});
Flight::route('GET /manager', function () {
    echo Flight::twig()->render('accueil.twig', ['titre' => 'Espace manager']);
});

Flight::route('POST /deconnexion', [\App\Controllers\utilisateurController::class, 'deconnecter']);

Flight::start();