<?php

require __DIR__ . '/../vendor/autoload.php';

Flight::set('flight.handle_errors', false); // temporaire : montre les vraies erreurs

use flight\Session;
use App\Controllers\Api\CartApiController;
use App\Controllers\CommandeController;
use App\Controllers\PlatsController;
use App\Controllers\UtilisateurController;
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


Flight::route('GET /',                    [PlatsController::class, 'index']);
Flight::route('POST /plats',              [PlatsController::class, 'ajouter']);
Flight::route('GET /commande',            [CommandeController::class, 'index']);
Flight::route('POST /commande/vider',     [CommandeController::class, 'vider']);
Flight::route('POST /commande/enregistrer',[CommandeController::class, 'enregistrer']);
Flight::route('POST /inscription',        [UtilisateurController::class, 'creer']);
Flight::route('POST /connexion',          [UtilisateurController::class, 'connecter']);

Flight::route('GET /connexion', function () {
    echo Flight::twig()->render('utilisateur/sign-in.twig', [
        'erreur' => ''
    ]);
});

Flight::route('GET /api/panier',              [CartApiController::class, 'show']);
Flight::route('PATCH /api/panier/lignes/@id', [CartApiController::class, 'update']);
Flight::route('DELETE /api/panier',           [CartApiController::class, 'clear']);

// Pages provisoires, pour tester la redirection (remplacées plus tard)
Flight::route('GET /employe', function () {
    echo Flight::twig()->render('accueil.twig', ['titre' => 'Espace employé']);
});
Flight::route('GET /manager', function () {
    echo Flight::twig()->render('accueil.twig', ['titre' => 'Espace manager']);
});

Flight::route('POST /deconnexion', [\App\Controllers\utilisateurController::class, 'deconnecter']);

Flight::start();