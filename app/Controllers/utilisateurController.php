<?php

namespace App\Controllers;

use App\Models\UtilisateurModel;

class utilisateurController
{
    function creer()
    {
        $request = \Flight::request()->data;
        $nom = $request['nom'] ?? '';
        $prenom = $request['prenom'] ?? '';
        $email = $request['mail'] ?? '';
        $mdp = $request['mdp'] ?? '';

        $id = UtilisateurModel::creer($nom, $prenom, $email, $mdp);
        if ($id !== null) {
            echo \Flight::twig()->render('utilisateur/form.twig', [
                'titre' => 'succes',
                'message' => 'utilisateur cree avec succes (Id' . $id . ')'
            ]);
        } else {
            // Erreur : email déjà utilisé
            echo \Flight::twig()->render('utilisateurs.twig', [
                'titre' => 'Erreur',
                'erreur' => 'Cet email est déjà utilisé.'
            ]);
        }
    }

        function connecter()
    {
        $request = \Flight::request()->data;
        $email = $request['email'] ?? '';
        $mdp = $request['mdp'] ?? '';

        $utilisateur = UtilisateurModel::verifier($email, $mdp);

        if ($utilisateur === null) {
            echo \Flight::twig()->render('utilisateur/sign-in.twig', [
                'erreur' => 'Email ou mot de passe incorrect'
            ]);
            return;
        }

        // Nouvel identifiant de session après connexion réussie
        \Flight::session()->regenerate();

        \Flight::session()->set('id', (int) $utilisateur['id']);
        \Flight::session()->set('nom', $utilisateur['prenom'] . ' ' . $utilisateur['nom']);
        \Flight::session()->set('role', (int) $utilisateur['idRole']);

        if ($utilisateur['idRole'] == UtilisateurModel::ROLE_MANAGER) {
            \Flight::redirect('/manager');
        } else {
            \Flight::redirect('/employe');
        }
    }
}
