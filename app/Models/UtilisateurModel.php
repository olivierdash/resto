<?php

namespace App\Models;

class UtilisateurModel
{

    const ROLE_EMPLOYE = 1;
    const ROLE_MANAGER = 2;
    const ROLE_ADMIN   = 3;

    public static function creer(string $nom, string $prenom, string $email, string $mdp): ?int
    {
        return self::creerAvecRole($nom, $prenom, $email, $mdp, self::ROLE_EMPLOYE);
    }

    public static function creerAvecRole(string $nom, string $prenom, string $email, string $mdp, int $idRole): ?int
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
        $stmt->execute([$nom, $prenom, $idRole, $email, password_hash($mdp, PASSWORD_DEFAULT)]);

        return (int) $db->lastInsertId();
    }

    public static function findByEmail(string $email): ?array
    {
        $db = \Flight::db();

        $stmt = $db->prepare(
            'SELECT id, nom, prenom, idRole, mdp FROM utilisateurs WHERE email = ?'
        );
        $stmt->execute([$email]);
        $utilisateur = $stmt->fetch();

        return $utilisateur ?: null;
    }

    public static function verifier(string $email, string $mdp): ?array
    {
        $utilisateur = self::findByEmail($email);

        // Email inconnu OU mauvais mot de passe : même réponse (null)
        if (!$utilisateur || !password_verify($mdp, $utilisateur['mdp'])) {
            return null;
        }

        // On ne renvoie jamais le mot de passe haché
        unset($utilisateur['mdp']);
        return $utilisateur;
    }

    public static function estActif(array $utilisateur): bool
    {
        // Compat: si la colonne n'existe pas encore, considérer actif.
        if (!array_key_exists('actif', $utilisateur)) {
            return true;
        }
        return (int) $utilisateur['actif'] === 1;
    }

    public static function enregistrerEchec(string $email): void
    {
        $stmt = \Flight::db()->prepare(
            'INSERT INTO tentatives_connexion (email) VALUES (?)'
        );
        $stmt->execute([$email]);
    }

    public static function compterEchecsRecents(string $email): int
    {
        $stmt = \Flight::db()->prepare(
            "SELECT COUNT(*) FROM tentatives_connexion
             WHERE email = ? AND dateTentative > datetime('now', '-10 minutes')"
        );
        $stmt->execute([$email]);
        return (int) $stmt->fetchColumn();
    }

    public static function effacerEchecs(string $email): void
    {
        $stmt = \Flight::db()->prepare(
            'DELETE FROM tentatives_connexion WHERE email = ?'
        );
        $stmt->execute([$email]);
    }

    public static function allAvecRole(): array
    {
        return \Flight::db()
            ->query('SELECT id, nom, prenom, email, idRole, role_libelle, actif FROM v_utilisateurs ORDER BY id DESC')
            ->fetchAll();
    }

    public static function setActif(int $id, bool $actif): bool
    {
        $stmt = \Flight::db()->prepare('UPDATE utilisateurs SET actif = :actif WHERE id = :id');
        return $stmt->execute([
            ':actif' => $actif ? 1 : 0,
            ':id'    => $id,
        ]);
    }

    public static function roleExiste(int $idRole): bool
    {
        $stmt = \Flight::db()->prepare('SELECT 1 FROM roles WHERE id = :id');
        $stmt->execute([':id' => $idRole]);
        return (bool) $stmt->fetchColumn();
    }
}
