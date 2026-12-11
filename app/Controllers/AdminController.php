<?php

namespace App\Controllers;

use App\Controllers\Interface\Controller;
use App\Models\UtilisateurModel;
use Flight;

class AdminController extends Controller
{
    public function dashboard(): void
    {
        $flash = $this->consumeFlash();

        $utilisateurs = UtilisateurModel::allAvecRole();
        $roles = Flight::db()->query('SELECT id, libelle FROM roles ORDER BY id')->fetchAll();

        $this->render('admin/dashboard.twig', [
            'titre'        => 'Administration',
            'utilisateurs' => $utilisateurs,
            'roles'        => $roles,
            'erreur'       => $flash['erreur'],
            'succes'       => $flash['succes'],
        ]);
    }

    public function creerUtilisateur(): void
    {
        $data   = Flight::request()->data;
        $nom    = trim((string) ($data['nom'] ?? ''));
        $prenom = trim((string) ($data['prenom'] ?? ''));
        $email  = trim((string) ($data['email'] ?? ''));
        $mdp    = (string) ($data['mdp'] ?? '');
        $idRole = (int) ($data['idRole'] ?? 0);

        if ($nom === '' || $prenom === '' || $email === '' || $mdp === '' || $idRole <= 0) {
            $this->redirect('/admin', ['erreur' => 'Tous les champs sont obligatoires.']);
            return;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->redirect('/admin', ['erreur' => "Le format de l'email est invalide."]);
            return;
        }

        if (!UtilisateurModel::roleExiste($idRole)) {
            $this->redirect('/admin', ['erreur' => 'Rôle invalide.']);
            return;
        }

        $id = UtilisateurModel::creerAvecRole($nom, $prenom, $email, $mdp, $idRole);
        if ($id === null) {
            $this->redirect('/admin', ['erreur' => 'Cet email est déjà utilisé.']);
            return;
        }

        $this->redirect('/admin', ['succes' => 'Utilisateur créé avec succès.']);
    }

    public function toggleUtilisateur(): void
    {
        $data = Flight::request()->data;
        $id   = (int) ($data['id'] ?? 0);
        $actif = (int) ($data['actif'] ?? 0);

        if ($id <= 0) {
            $this->redirect('/admin', ['erreur' => 'Utilisateur invalide.']);
            return;
        }

        $current = $this->currentUser();
        if ($current && (int) $current['id'] === $id) {
            $this->redirect('/admin', ['erreur' => 'Vous ne pouvez pas désactiver votre propre compte.']);
            return;
        }

        UtilisateurModel::setActif($id, $actif === 1);
        $this->redirect('/admin', ['succes' => $actif === 1 ? 'Utilisateur réactivé.' : 'Utilisateur désactivé.']);
    }
}
