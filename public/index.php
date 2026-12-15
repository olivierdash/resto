<?php
require __DIR__ . '/../vendor/autoload.php';
ini_set('display_errors', '1');
error_reporting(E_ALL);

use flight\Session;
use App\Controllers\Api\CartApiController;
use App\Controllers\Api\CommandeSearchApiController;
use App\Controllers\Api\ClientApiController;
use App\Controllers\CommandeController;
use App\Controllers\ClientController;
use App\Controllers\PaiementController;
use App\Controllers\PlatsController;
use App\Controllers\StatistiqueController;
use App\Controllers\UtilisateurController;
use App\Controllers\AdminController;
use App\Models\UtilisateurModel;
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

$mwManager = new RoleMiddleware(UtilisateurModel::ROLE_MANAGER);
$mwStaff   = new RoleMiddleware(
    UtilisateurModel::ROLE_EMPLOYE,
    UtilisateurModel::ROLE_MANAGER
);
$mwStaffs = new RoleMiddleware(
    UtilisateurModel::ROLE_EMPLOYE,
    UtilisateurModel::ROLE_MANAGER
);
$mwAdmin   = new RoleMiddleware(UtilisateurModel::ROLE_ADMIN);

// ─── Routes publiques ───────────────────────────────────────────

Flight::route('/', [PlatsController::class, 'catalogue']);

Flight::group('/inscription', function () {
    Flight::route('GET /',  [UtilisateurController::class, 'inscription']);
    Flight::route('POST /', [ClientController::class, 'creer']);
});

Flight::group('/connexion', function () {
    Flight::route('GET /',  [UtilisateurController::class, 'formulaire']);
    Flight::route('POST /', [UtilisateurController::class, 'connecter']);
});

Flight::route('POST /deconnexion', [UtilisateurController::class, 'deconnecter']);

// ─── Routes Admin ───────────────────────────────────────────────
Flight::group('/admin', function () {
    Flight::route('GET /', [AdminController::class, 'dashboard']);
    Flight::route('POST /utilisateurs', [AdminController::class, 'creerUtilisateur']);
    Flight::route('PATCH /utilisateurs', [AdminController::class, 'toggleUtilisateur']);
    // Fallback HTML (les formulaires HTML ne supportent que GET/POST)
    Flight::route('POST /utilisateurs/toggle', [AdminController::class, 'toggleUtilisateur']);
}, [$mwAdmin]);

Flight::group('/api/panier', function () {
    Flight::route('GET /',             [CartApiController::class, 'show']);
    Flight::route('PATCH /lignes/@id', [CartApiController::class, 'update']);
    Flight::route('DELETE /',          [CartApiController::class, 'clear']);
});

Flight::group('', function () {
    Flight::group('/plats', function () {
        Flight::route('POST /ajouter',   [PlatsController::class, 'ajouter']);
        Flight::route('GET /modifier',   [PlatsController::class, 'modifier']);
        Flight::route('POST /modifier',  [PlatsController::class, 'enregistrerModification']);
    });

    Flight::group('/manager', function () {
        Flight::route('GET /dashboard', [StatistiqueController::class, 'dashboard']);
        // Flight::route('GET /catalogue',            [PlatsController::class, 'catalogue']);
        Flight::route('POST /plats/ajouter',       [PlatsController::class, 'ajouter']);
        Flight::route('POST /plats/@id/toggle',    [PlatsController::class, 'toggle']);

        Flight::route('GET /', function () {
            Flight::redirect('/manager/dashboard');
        });
    });
}, [$mwManager]);

// ─── Routes Employé (staff) ───────────────────────────
Flight::group('', function () {
    Flight::route('GET /', [PlatsController::class, 'index']);
    Flight::route('GET /plats/@id:[0-9]+', [PlatsController::class, 'show']);

    Flight::group('/commande', function () {
        Flight::route('GET /',       [CommandeController::class, 'index']);
        Flight::route('POST /vider', [CommandeController::class, 'vider']);
    });
    Flight::route('GET /employe',               [PlatsController::class, 'index']);
    Flight::route('POST /commande/enregistrer', [CommandeController::class, 'enregistrer']);

    Flight::group('/caisse', function () {
        Flight::route('GET /',       [PaiementController::class, 'index']);
        Flight::route('POST /payer', [PaiementController::class, 'payer']);
    });

    Flight::group('/api/commandes', function () {
        Flight::route('GET /recherche', [CommandeSearchApiController::class, 'rechercher']);
        Flight::route('GET /@id',       [CommandeSearchApiController::class, 'detail']);
    });

    Flight::route('GET /commandes', [StatistiqueController::class, 'commandes']);
}, [$mwStaff]);

Flight::group('', function () {
    Flight::route('GET /clients',  [ClientController::class, 'index']);
    Flight::group('/api/clients', function () {
        Flight::route('GET /recherche', [ClientApiController::class, 'rechercher']);
        Flight::route('POST /',         [ClientController::class, 'creer']);
    });
}, [$mwStaffs]);

// ─── Hook : injecter la session dans Twig (AVANT start) ─────────
Flight::before('start', function () {
    $s = Flight::session();
    Flight::twig()->addGlobal('session', [
        'id'   => $s->get('id'),
        'nom'  => $s->get('nom'),
        'role' => $s->get('role'),
    ]);
});

// ─── 404 : toute URL qui ne correspond à aucune route ───────────
Flight::map('notFound', function () {
    if (str_starts_with(Flight::request()->url, '/api/')) {
        \App\Utils\ApiResponse::notFound('Ressource introuvable.');
        return;
    }

    Flight::response()->status(404);
    echo Flight::twig()->render('error.twig', [
        'titre'   => 'Page introuvable',
        'code'    => 404,
        'message' => "La page demandée n'existe pas ou a été déplacée.",
        'chemin'  => Flight::request()->url,
    ]);
});

Flight::start();
