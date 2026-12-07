<?php
namespace App\Controllers;

use App\Models\PlatModel;

class PlatsController extends Controller
{
    /**
     * Page d'accueil : carte complète, groupée par catégorie.
     */
    public function index(): void
    {
        $this->render('accueil.twig', [
            'titre'             => 'Notre carte',
            'platsParCategorie' => PlatModel::all(),
        ]);
    }
}