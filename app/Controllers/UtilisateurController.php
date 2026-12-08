<?php
// app/controllers/UtilisateurController.php

namespace App\Controllers;

use App\Controllers\Interface\Controller;
use App\Models\UtilisateurModel;
use Flight;

class UtilisateurController extends Controller
{
    /** GET /inscription — formulaire d'inscription */
    public function inscription(): void
    {
        $flash = $this->consumeFlash();

        $this->render('utilisateur/sign-up.twig', [
            'erreur' => $flash['erreur'],
            'succes' => $flash['succes'],
        ]);
    }

    /** GET /connexion — formulaire de connexion */
    public function formulaire(): void
    {
        $flash = $this->consumeFlash();

        $this->render('utilisateur/sign-in.twig', [
            'erreur' => $flash['erreur'],
            'succes' => $flash['succes'],
        ]);
    }

    public function creer(): void
    {
        $request = Flight::request()->data;
        $nom     = trim((string) ($request['nom']    ?? ''));
        $prenom  = trim((string) ($request['prenom'] ?? ''));
        $email   = trim((string) ($request['email']  ?? ''));
        $mdp     = (string) ($request['mdp'] ?? '');

        if ($nom === '' || $prenom === '' || $email === '' || $mdp === '') {
            $this->flash('erreur', 'Tous les champs sont obligatoires.');
            $this->redirect('/inscription');
            return;
        }

        $id = UtilisateurModel::creer($nom, $prenom, $email, $mdp);

        if ($id === null) {
            $this->flash('erreur', 'Cet email est déjà utilisé.');
            $this->redirect('/inscription');
            return;
        }

        $this->flash('succes', 'Utilisateur créé avec succès. Vous pouvez vous connecter.');
        $this->redirect('/connexion');
    }

    public function connecter(): void
    {
        $request = Flight::request()->data;
        $email   = $request['email'] ?? '';
        $mdp     = $request['mdp']   ?? '';

        // 1. Vérifier si trop de tentatives
        if (UtilisateurModel::compterEchecsRecents($email) >= 5) {
            $this->render('utilisateur/sign-in.twig', [
                'erreur' => 'Trop de tentatives. Veuillez réessayer dans 10 minutes.',
            ]);
            return;
        }

        $utilisateur = UtilisateurModel::verifier($email, $mdp);

        if ($utilisateur === null) {
            // 2. Enregistrer l'échec
            UtilisateurModel::enregistrerEchec($email);
            
            $this->render('utilisateur/sign-in.twig', [
                'erreur' => 'Email ou mot de passe incorrect',
                'succes' => null,
            ]);
            return;
        }

        // 3. Succès : effacer les échecs et connecter
        UtilisateurModel::effacerEchecs($email);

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
