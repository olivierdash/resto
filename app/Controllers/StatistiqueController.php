<?php

namespace App\Controllers;

use App\Controllers\Interface\Controller;
use App\Models\StatistiqueModel;
use Flight;

class StatistiqueController extends Controller
{
    public function dashboard(): void
    {
        $dateDebut = Flight::request()->query['date_debut'] ?? '';
        $dateFin   = Flight::request()->query['date_fin'] ?? '';

        $granularite = Flight::request()->query['periode'] ?? 'jour';
        if (!in_array($granularite, ['jour', 'semaine', 'mois'], true)) {
            $granularite = 'jour';
        }

        $erreurs = [];
        if (!empty($dateDebut) && !empty($dateFin) && $dateDebut > $dateFin) {
            $erreurs[] = "La date de début ne peut pas être supérieure à la date de fin.";
            $dateDebut = '';
            $dateFin = '';
        }

        $stats = [
            'ca' => StatistiqueModel::getChiffreAffaires($dateDebut, $dateFin),
            'nb_commandes' => StatistiqueModel::getNombreCommandes($dateDebut, $dateFin),
            'panier_moyen' => StatistiqueModel::getPanierMoyen($dateDebut, $dateFin),
            'top_plats' => StatistiqueModel::getTopPlats($dateDebut, $dateFin),
            'ventes_employes' => StatistiqueModel::getVentesParEmploye($dateDebut, $dateFin),
            'ventes_categories' => StatistiqueModel::getVentesParCategorie($dateDebut, $dateFin),
            'ca_periode' => StatistiqueModel::getCaParPeriode($granularite, $dateDebut, $dateFin)
        ];

        $this->render('manager/dashboard.twig', [
            'titre' => 'Résultats des ventes',
            'stats' => $stats,
            'date_debut' => $dateDebut,
            'date_fin' => $dateFin,
            'granularite' => $granularite,
            'erreurs' => $erreurs
        ]);
    }
    public function commandes(): void
    {
        $dateDebut = Flight::request()->query['date_debut'] ?? '';
        $dateFin   = Flight::request()->query['date_fin'] ?? '';
        $statut    = Flight::request()->query['statut'] ?? '';
        $page      = max(1, (int)(Flight::request()->query['page'] ?? 1));

        if (!in_array($statut, ['', 'cree', 'valide', 'annulee'], true)) {
            $statut = '';
        }

        $limit  = 20;
        $offset = ($page - 1) * $limit;

        $commandes = StatistiqueModel::getCommandesDetaillees(
            $dateDebut,
            $dateFin,
            $statut,
            $limit,
            $offset
        );

        $this->render('manager/commandes.twig', [
            'titre'      => 'Liste des commandes',
            'commandes'  => $commandes,
            'date_debut' => $dateDebut,
            'date_fin'   => $dateFin,
            'statut'     => $statut,
            'page'       => $page
        ]);
    }
}
