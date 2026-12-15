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
            'peutGerer'         => $user !== null && in_array((int) $user['role'], [UtilisateurModel::ROLE_MANAGER], true),
            'connecte'          => $user !== null,
            'quantites'         => $quantites,
        ]);
    }

    public function show($id): void
    {
        $id = (int) $id;
        $flash = $this->consumeFlash();
        $user  = $this->currentUser();
        $plat  = PlatModel::find($id);

        if ($plat === null) {
            Flight::response()->status(404);
            $this->render('error.twig', [
                'titre'   => 'Plat introuvable',
                'code'    => 404,
                'message' => "Le plat demandé n'existe pas.",
            ]);
            return;
        }

        $plat['prix_fmt'] = $plat['prix'] !== null ? Format::formatPrice((int) $plat['prix']) : '—';
        $estManager = $user !== null && (int) $user['role'] === UtilisateurModel::ROLE_MANAGER;

        $this->render('plats/detail.twig', [
            'titre'      => $plat['libelle'],
            'plat'       => $plat,
            'categories' => $estManager ? CategoryModel::all() : [],
            'peutModifier' => $estManager,
            'erreur'     => $flash['erreur'],
            'succes'     => $flash['succes'],
        ]);
    }

    public function ajouter(): void
    {

        $data        = Flight::request()->data;
        $libelle     = trim((string) ($data['libelle'] ?? ''));
        $idCategorie = (int) ($data['idCategorie'] ?? 0);
        $prix        = (int) ($data['prix'] ?? 0);

        try {
            PlatModel::create($libelle, $idCategorie, $prix);
            $this->flash('succes', "Plat « {$libelle} » ajouté.");
        } catch (\InvalidArgumentException $e) {
            $this->flash('erreur', $e->getMessage());
        } catch (\PDOException $e) {
            error_log('Ajout plat : ' . $e->getMessage());
            $this->flash('erreur', "Impossible d'ajouter le plat.");
        }
        $this->redirect('/manager/catalogue');
    }

    public function catalogue(): void
    {
        $flash = $this->consumeFlash();

        $this->render('manager/catalogue.twig', [
            'categories' => CategoryModel::all(),
            'platsParCategorie' => PlatModel::all(),
            'erreur' => $flash['erreur'],
            'succes' => $flash['succes'],
        ]);
    }

    public function modifier(): void
    {
        $flash = $this->consumeFlash();

        $id   = (int) (Flight::request()->query['id'] ?? 0);
        $plat = $id > 0 ? PlatModel::find($id) : null;

        $plats = PlatModel::allFlat();
        foreach ($plats as &$p) {
            $p['prix_fmt'] = $p['prix'] !== null
                ? Format::formatPrice((int) $p['prix'])
                : '—';
        }
        unset($p);

        $this->render('plats/update.twig', [
            'titre'      => 'Modifier un plat',
            'plats'      => $plats,
            'categories' => CategoryModel::all(),
            'plat'       => $plat,
            'erreur'     => $flash['erreur'],
            'succes'     => $flash['succes'],
        ]);
    }

    public function enregistrerModification(): void
    {
        $data = Flight::request()->data;
        $id   = (int) ($data['id'] ?? 0);
        $redirect = trim((string) ($data['redirect'] ?? ''));

        $cible = $redirect !== '' ? $redirect : '/plats/modifier?id=' . $id;

        if ($id <= 0) {
            $this->flash('erreur', 'Plat invalide.');
            $this->redirect($redirect !== '' ? $redirect : '/plats/modifier');
            return;
        }

        try {
            PlatModel::update($id, [
                'libelle'     => (string) ($data['libelle']     ?? ''),
                'idCategorie' => (int)    ($data['idCategorie'] ?? 0),
                'prix'        => (int)    ($data['prix']        ?? 0),
                'desactiver'  => !empty($data['desactiver']),
            ]);
            $this->flash('succes', 'Plat modifié avec succès.');
        } catch (\InvalidArgumentException $e) {
            $this->flash('erreur', $e->getMessage());
        } catch (\PDOException $e) {
            error_log('Modification plat #' . $id . ' : ' . $e->getMessage());
            $this->flash('erreur', 'Impossible de modifier le plat.');
        }

        $this->redirect($cible);
    }

    /**
     * Active ou désactive un plat (Tâche 8)
     */
    public function toggle($id): void
    {
        $id = (int) $id;

        $plat = PlatModel::find($id);
        if ($plat) {
            $nouvelEtat = $plat['desactiver'] == 1 ? 0 : 1;
            PlatModel::update($id, ['desactiver' => $nouvelEtat]);
            $this->flash('succes', 'Statut du plat mis à jour.');
        } else {
            $this->flash('erreur', "Plat introuvable (id={$id}).");
        }

        $this->redirect('/manager/catalogue');
    }
}
