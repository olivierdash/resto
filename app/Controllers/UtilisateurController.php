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
        $email   = trim((string) ($request['email'] ?? ''));
        $mdp     = (string) ($request['mdp'] ?? '');

        $erreurs = [];
        if ($email === '') {
            $erreurs['email'] = "L'email est obligatoire.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreurs['email'] = "Le format de l'email est invalide.";
        }

        if ($mdp === '') {
            $erreurs['mdp'] = 'Le mot de passe est obligatoire.';
        }

        if (!empty($erreurs)) {
            $this->render('utilisateur/sign-in.twig', [
                'erreurs' => $erreurs,
                'old'     => ['email' => $email],
            ]);
            return;
        }

        // Limite de tentatives
        if (UtilisateurModel::compterEchecsRecents($email) >= 5) {
            $this->render('utilisateur/sign-in.twig', [
                'erreurs' => ['global' => 'Trop de tentatives. Veuillez réessayer dans 10 minutes.'],
                'old'     => ['email' => $email],
            ]);
            return;
        }

        $utilisateur = UtilisateurModel::findByEmail($email);

        // Cas 2 : email inconnu
        if ($utilisateur === null) {
            $this->render('utilisateur/sign-in.twig', [
                'erreurs' => ['email' => 'Compte introuvable.'],
                'old'     => ['email' => $email],
            ]);
            return;
        }

        // Cas 1 : email connu mais mot de passe faux
        if (!password_verify($mdp, $utilisateur['mdp'])) {
            UtilisateurModel::enregistrerEchec($email);

            $this->render('utilisateur/sign-in.twig', [
                'erreurs' => ['mdp' => 'Mot de passe erroné.'],
                'old'     => ['email' => $email],
            ]);
            return;
        }

        if (!UtilisateurModel::estActif($utilisateur)) {
            $this->render('utilisateur/sign-in.twig', [
                'erreurs' => ['global' => "Ce compte est désactivé. Contactez l'administrateur."],
                'old'     => ['email' => $email],
            ]);
            return;
        }

        // Succès
        UtilisateurModel::effacerEchecs($email);
        unset($utilisateur['mdp']);

        Flight::session()->regenerate();
        Flight::session()->set('id',   (int) $utilisateur['id']);
        Flight::session()->set('nom',  $utilisateur['prenom'] . ' ' . $utilisateur['nom']);
        Flight::session()->set('role', (int) $utilisateur['idRole']);

        if ((int) $utilisateur['idRole'] === UtilisateurModel::ROLE_ADMIN) {
            $this->redirect('/admin');
        } elseif ((int) $utilisateur['idRole'] === UtilisateurModel::ROLE_MANAGER) {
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
