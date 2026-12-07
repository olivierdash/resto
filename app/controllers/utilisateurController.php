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
}
