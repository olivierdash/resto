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

        // Ajoute les prix formatés pour Twig
        foreach ($snapshot['lignes'] as &$ligne) {
            $ligne['prix_fmt']       = $ligne['prix'] !== null
                ? Format::formatPrice($ligne['prix']) : '—';
            $ligne['sous_total_fmt'] = Format::formatPrice($ligne['sous_total']);
        }

        $this->render('accueil.twig', [
            'platsParCategorie' => PlatModel::all(),
            'categories'        => CategoryModel::all(),
            'erreur'            => $flash['erreur'],
            'succes'            => $flash['succes'],
            'peutAjouter'       => $user !== null
                && $user['role'] === UtilisateurModel::ROLE_MANAGER,
            'panier'            => $snapshot,
            'panier_total_fmt'  => Format::formatPrice($snapshot['total_prix']),
        ]);
    }

    public function ajouter(): void
    {

        $data        = Flight::request()->data;
        $libelle     = trim((string) ($data['libelle'] ?? ''));
        $idCategorie = (int) ($data['idCategorie'] ?? 0);

        if ($libelle === '' || $idCategorie <= 0) {
            $this->flash('erreur', 'Libellé et catégorie obligatoires.');
            $this->redirect('/');
            return;
        }

        try {
            PlatModel::create($libelle, $idCategorie);
            $this->flash('succes', "Plat « {$libelle} » ajouté.");
        } catch (\PDOException $e) {
            $this->flash('erreur', "Impossible d'ajouter « {$libelle} » (doublon ou catégorie invalide).");
        }
        $this->redirect('/');
    }
}