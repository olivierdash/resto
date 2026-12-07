<?php
    namespace App\Controllers;

use App\Models\UtilisateurModel;

    class utilisateurController
    {
        function creer() {
            $request = \Flight::request()->data;
            $nom = $request['nom'] ?? '';
            $prenom = $request['prenom'] ?? '';
            $email = $request['mail'] ?? '';
            $mdp = $request['mdp'] ?? '';

            $id = UtilisateurModel::creer($nom, $prenom, $email, $mdp);
            if ($id !== null) {
                echo \Flight::twig()->render('utilisateur/form.twig', ['utilisateur' => ]);
            }
        }
    }
    