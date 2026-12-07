<?php
namespace App\Controllers;

use App\Models\PlatModel;
use App\Models\UtilisateurModel;
use App\Models\CategoryModel;
use Flight;

class PlatsController extends Controller
{
    /**
     * Page d'accueil : carte complète, groupée par catégorie.
     */
    public function index(): void
    {
        $session = Flight::session();

        $erreur = $session->get('erreur');
        $succes = $session->get('succes');
        $session->delete('erreur');
        $session->delete('succes');

        // Peut-on afficher le formulaire ? (manager uniquement)
        $user = $this->currentUser();
        $peutAjouter = $user !== null
            && $user['role'] === UtilisateurModel::ROLE_MANAGER;

        $this->render('accueil.twig', [
            'titre'             => 'Notre carte',
            'platsParCategorie' => PlatModel::all(),
            'categories'        => CategoryModel::all(),
            'erreur'            => $erreur,
            'succes'            => $succes,
            'peutAjouter'       => $peutAjouter,
        ]);
    }

        public function ajouter(): void
    {
        // Réservé aux managers
        $this->requireRole(UtilisateurModel::ROLE_MANAGER);

        $request     = Flight::request()->data;
        $libelle     = trim((string) ($request['libelle'] ?? ''));
        $idCategorie = (int) ($request['idCategorie'] ?? 0);

        // Validation basique
        if ($libelle === '' || $idCategorie <= 0) {
            Flight::session()->set('erreur', 'Le libellé et la catégorie sont obligatoires.');
            $this->redirect('/');
            return;
        }

        try {
            PlatModel::create($libelle, $idCategorie);
            Flight::session()->set('succes', "Plat « {$libelle} » ajouté.");
        } catch (\PDOException $e) {
            // Contrainte UNIQUE (libellé déjà pris) ou FOREIGN KEY (catégorie inexistante)
            Flight::session()->set('erreur', "Impossible d'ajouter « {$libelle} » : libellé déjà utilisé ou catégorie invalide.");
        }

        $this->redirect('/');
    }
}