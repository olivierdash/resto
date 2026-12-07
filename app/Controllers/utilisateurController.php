<?php
// app/controllers/UtilisateurController.php

namespace App\Controllers;

use App\Models\UtilisateurModel;
use Flight;

class UtilisateurController extends Controller
{
    public function creer(): void
    {
        $request = Flight::request()->data;
        $nom     = $request['nom']    ?? '';
        $prenom  = $request['prenom'] ?? '';
        $email   = $request['mail']   ?? '';
        $mdp     = $request['mdp']    ?? '';

        $id = UtilisateurModel::creer($nom, $prenom, $email, $mdp);

        if ($id !== null) {
            $this->render('utilisateur/form.twig', [
                'titre'   => 'Succès',
                'message' => 'Utilisateur créé avec succès (Id ' . $id . ')',
            ]);
        } else {
            $this->render('utilisateurs.twig', [
                'titre'  => 'Erreur',
                'erreur' => 'Cet email est déjà utilisé.',
            ]);
        }
    }

    public function connecter(): void
    {
        $request = Flight::request()->data;
        $email   = $request['email'] ?? '';
        $mdp     = $request['mdp']   ?? '';

        $utilisateur = UtilisateurModel::verifier($email, $mdp);

        if ($utilisateur === null) {
            $this->render('utilisateur/sign-in.twig', [
                'erreur' => 'Email ou mot de passe incorrect',
            ]);
            return;
        }

        // Nouvel identifiant de session après connexion réussie
        Flight::session()->regenerate();
        Flight::session()->set('id',   (int) $utilisateur['id']);
        Flight::session()->set('nom',  $utilisateur['prenom'] . ' ' . $utilisateur['nom']);
        Flight::session()->set('role', (int) $utilisateur['idRole']);

        if ($utilisateur['idRole'] == UtilisateurModel::ROLE_MANAGER) {
            $this->redirect('/manager');
        } else {
            $this->redirect('/employe');
        }
    }

    public function deconnecter(): void
    {
        \Flight::session()->clear();
        \Flight::redirect('/connexion');
    }
}
