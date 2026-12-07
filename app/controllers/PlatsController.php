<?php
// app/controllers/PlatsController.php

namespace App\Controllers;

use App\Models\PlatModel;
use Flight;

class PlatsController
{
    /**
     * Page d'accueil : carte complète, groupée par catégorie.
     * Seuls les plats actifs sont affichés.
     */
    public function index(): void
    {
        $platsParCategorie = PlatModel::all();

        echo Flight::twig()->render('accueil.twig', [
            'titre'             => 'Notre carte',
            'platsParCategorie' => $platsParCategorie,
        ]);
    }
}