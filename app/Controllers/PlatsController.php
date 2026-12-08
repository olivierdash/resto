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

    private function requireManager(): void
    {
        $user = $this->currentUser();
        if ($user === null || $user['role'] !== UtilisateurModel::ROLE_MANAGER) {
            $this->flash('erreur', "Accès refusé. Vous devez être manager.");
            $this->redirect('/');
            exit;
        }
    }

    public function ajouter(): void
    {
        $this->requireManager(); // <-- SÉCURITÉ AJOUTÉE ICI

        $data        = Flight::request()->data;
        $libelle     = trim((string) ($data['libelle'] ?? ''));
        $idCategorie = (int) ($data['idCategorie'] ?? 0);
        $prix        = (int) ($data['prix'] ?? 0);

        if ($libelle === '' || $idCategorie <= 0 || $prix <= 0) {
            $this->flash('erreur', 'Libellé, catégorie et prix obligatoires.');
            $this->redirect('/manager/catalogue');
            return;
        }

        try {
            PlatModel::create($libelle, $idCategorie, $prix);
            $this->flash('succes', "Plat « {$libelle} » ajouté.");
        } catch (\PDOException $e) {
            error_log('Ajout plat : ' . $e->getMessage());
            $this->flash('erreur', "Impossible d'ajouter « {$libelle} » (doublon ou catégorie invalide).");
        }
        $this->redirect('/manager/catalogue');
    }

    public function catalogue(): void
    {
        $this->requireManager();
        $flash = $this->consumeFlash();

        $this->render('manager/catalogue.twig', [
            'categories' => CategoryModel::all(),
            'platsParCategorie' => PlatModel::all(),
            'erreur' => $flash['erreur'],
            'succes' => $flash['succes'],
        ]);
    }

    /**
     * Active ou désactive un plat (Tâche 8)
     */
    public function toggle(int $id): void
    {
        $this->requireManager();
        
        $plat = PlatModel::find($id);
        if ($plat) {
            $nouvelEtat = $plat['desactiver'] == 1 ? 0 : 1;
            PlatModel::update($id, ['desactiver' => $nouvelEtat]);
            $this->flash('succes', "Statut du plat mis à jour.");
        }
        
        $this->redirect('/manager/catalogue');
    }
}
