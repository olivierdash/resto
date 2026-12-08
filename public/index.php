<?php

require __DIR__ . '/../vendor/autoload.php';
ini_set('display_errors', '1');
error_reporting(E_ALL);
Flight::set('flight.handle_errors', false); // temporaire : montre les vraies erreurs

use flight\Session;
use App\Controllers\Api\CartApiController;
use App\Controllers\Api\CommandeSearchApiController;
use App\Controllers\CommandeController;
use App\Controllers\PaiementController;
use App\Controllers\PlatsController;
use App\Controllers\StatistiqueController;
use App\Models\UtilisateurModel;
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
Flight::route('GET /caisse',              [PaiementController::class, 'index']);
Flight::route('POST /caisse/payer',       [PaiementController::class, 'payer']);
Flight::route('GET /inscription',         [UtilisateurController::class, 'inscription']);
Flight::route('POST /inscription',        [UtilisateurController::class, 'creer']);
Flight::route('GET /connexion',           [UtilisateurController::class, 'formulaire']);
Flight::route('POST /connexion',          [UtilisateurController::class, 'connecter']);

Flight::route('GET /api/panier',              [CartApiController::class, 'show']);
Flight::route('PATCH /api/panier/lignes/@id', [CartApiController::class, 'update']);
Flight::route('DELETE /api/panier',           [CartApiController::class, 'clear']);

Flight::route('GET /api/commandes/recherche', [CommandeSearchApiController::class, 'rechercher']);
Flight::route('GET /api/commandes/@id',       [CommandeSearchApiController::class, 'detail']);

// Espaces par rôle : le catalogue est rendu avec les mêmes données que la page d'accueil
Flight::route('GET /employe', [PlatsController::class, 'index']);
Flight::route('GET /manager', [PlatsController::class, 'index']);

Flight::route('POST /deconnexion', [UtilisateurController::class, 'deconnecter']);
// Routes protégées pour le Manager (Besoin 2)
Flight::route('GET /manager/dashboard', function () {
    // Remplacer par la logique exacte de votre middleware si différente
    RoleMiddleware::check(UtilisateurModel::ROLE_MANAGER);
    $controller = new StatistiqueController();
    $controller->dashboard();
});

Flight::route('GET /manager/commandes', function () {
    RoleMiddleware::check(UtilisateurModel::ROLE_MANAGER);
    $controller = new StatistiqueController();
    $controller->commandes();
});

// Attention : vous aviez déjà une route GET /manager provisoire. 
// Remplacez-la par la redirection vers le dashboard :
Flight::route('GET /manager', function () {
    Flight::redirect('/manager/dashboard');
});


Flight::start();
