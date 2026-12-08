<?php

namespace App\Controllers;

use App\Controllers\Interface\Controller;
use App\Models\PlatModel;
use App\Models\CategoryModel;
use App\Models\UtilisateurModel;
use App\Services\CartService;
use App\Utils\Format;
use Flight;

class PlatsController extends Controller
{
    public function index(): void
    {
        $flash = $this->consumeFlash();
        $user  = $this->currentUser();

        $snapshot = (new CartService())->snapshot();

        // Ajoute les prix formatés et la quantité par plat pour Twig
        $quantites = [];
        foreach ($snapshot['lignes'] as &$ligne) {
            $ligne['prix_fmt']       = $ligne['prix'] !== null
                ? Format::formatPrice($ligne['prix']) : '—';
            $ligne['sous_total_fmt'] = Format::formatPrice($ligne['sous_total']);
            $quantites[(int) $ligne['idPlat']] = (int) $ligne['quantite'];
        }
        unset($ligne);

        $this->render('accueil.twig', [
            'platsParCategorie' => PlatModel::all(),
            'categories'        => CategoryModel::all(),
            'erreur'            => $flash['erreur'],
            'succes'            => $flash['succes'],
            'peutAjouter'       => $user !== null
                && $user['role'] == UtilisateurModel::ROLE_MANAGER,
            'connecte'          => $user !== null,
            'quantites'         => $quantites,
        ]);
    }

    public function ajouter(): void
    {

        $data        = Flight::request()->data;
        $libelle     = trim((string) ($data['libelle'] ?? ''));
        $idCategorie = (int) ($data['idCategorie'] ?? 0);
        $prix        = (int) ($data['prix'] ?? 0);

        if ($libelle === '' || $idCategorie <= 0 || $prix <= 0) {
            $this->flash('erreur', 'Libellé, catégorie et prix obligatoires.');
            $this->redirect('/');
            return;
        }

        try {
            PlatModel::create($libelle, $idCategorie, $prix);
            $this->flash('succes', "Plat « {$libelle} » ajouté.");
        } catch (\PDOException $e) {
            error_log('Ajout plat : ' . $e->getMessage());
            $this->flash('erreur', "Impossible d'ajouter « {$libelle} » (doublon ou catégorie invalide).");
        }
        $this->redirect('/');
    }
}
