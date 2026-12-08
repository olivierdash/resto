<?php
namespace App\Controllers;

use App\Controllers\Interface\Controller;
use App\Models\StatistiqueModel;
use Flight;

class StatistiqueController extends Controller
{
    public function dashboard(): void
    {
        // Besoin 6 : Récupération et validation des filtres
        $dateDebut = Flight::request()->query['date_debut'] ?? '';
        $dateFin   = Flight::request()->query['date_fin'] ?? '';
        
        $erreurs = [];
        if (!empty($dateDebut) && !empty($dateFin) && $dateDebut > $dateFin) {
            $erreurs[] = "La date de début ne peut pas être supérieure à la date de fin.";
            // On remet les dates à vide en cas d'erreur
            $dateDebut = ''; $dateFin = '';
        }

        // Récupération des données
        $stats = [
            'ca' => StatistiqueModel::getChiffreAffaires($dateDebut, $dateFin),
            'nb_commandes' => StatistiqueModel::getNombreCommandes($dateDebut, $dateFin),
            'panier_moyen' => StatistiqueModel::getPanierMoyen($dateDebut, $dateFin),
            'top_plats' => StatistiqueModel::getTopPlats($dateDebut, $dateFin),
            'ventes_employes' => StatistiqueModel::getVentesParEmploye($dateDebut, $dateFin),
            'ventes_categories' => StatistiqueModel::getVentesParCategorie($dateDebut, $dateFin)
        ];

        $this->render('manager/dashboard.twig', [
            'titre' => 'Résultats des ventes',
            'stats' => $stats,
            'date_debut' => $dateDebut,
            'date_fin' => $dateFin,
            'erreurs' => $erreurs
        ]);
    }

    public function commandes(): void
    {
        $dateDebut = Flight::request()->query['date_debut'] ?? '';
        $dateFin   = Flight::request()->query['date_fin'] ?? '';
        $page      = max(1, (int)(Flight::request()->query['page'] ?? 1));
        
        $limit = 20;
        $offset = ($page - 1) * $limit;

        $commandes = StatistiqueModel::getCommandesDetaillees($dateDebut, $dateFin, $limit, $offset);

        $this->render('manager/commandes.twig', [
            'titre' => 'Liste des commandes',
            'commandes' => $commandes,
            'date_debut' => $dateDebut,
            'date_fin' => $dateFin,
            'page' => $page
        ]);
    }
}