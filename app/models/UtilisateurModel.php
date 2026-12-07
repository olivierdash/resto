<?php

namespace App\Models;

class UtilisateurModel
{

    const ROLE_EMPLOYE = 1;
    const ROLE_MANAGER = 2;
    public static function creer(string $nom, string $prenom, string $email, string $mdp): ?int
    {
        $db = \Flight::db();

        $stmt = $db->prepare('SELECT id FROM utilisateurs WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            return null; // email déjà utilisé
        }

        $stmt = $db->prepare(
            'INSERT INTO utilisateurs (nom, prenom, idRole, email, mdp) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$nom, $prenom, self::ROLE_EMPLOYE, $email, password_hash($mdp, PASSWORD_DEFAULT)]);

        return (int) $db->lastInsertId();
    }
}
