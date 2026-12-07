<?php
namespace App\Models;

use Flight;

class CommandeModel
{
    public static function enregistrer(
        array $lignes,
        int $idUtilisateur,
        int $idTable,
        int $idStatusCommande
    ): array {
        $db = Flight::db();
        $db->beginTransaction();

        try {
            $numero = self::genererNumeroUnique();
            $stmt   = $db->prepare(
                'INSERT INTO commandes
                    (numeroCommande, idTable, idStatusCommande, idUtilisateur)
                 VALUES (:numero, :idTable, :idStatus, :idUtilisateur)'
            );
            $stmt->execute([
                ':numero'        => $numero,
                ':idTable'       => $idTable,
                ':idStatus'      => $idStatusCommande,
                ':idUtilisateur' => $idUtilisateur,
            ]);
            $idCommande = (int) $db->lastInsertId();

            $stmtLigne = $db->prepare(
                'INSERT INTO ligne_commandes (idCommande, idHistorique_plat, quantite)
                 VALUES (:idCommande, :idHisto, :quantite)'
            );
            foreach ($lignes as $idPlat => $quantite) {
                $histo = PlatModel::historiqueCourant((int) $idPlat);
                if ($histo === null) {
                    throw new \RuntimeException(
                        "Aucun prix courant pour le plat #{$idPlat}."
                    );
                }
                $stmtLigne->execute([
                    ':idCommande' => $idCommande,
                    ':idHisto'    => $histo['id'],
                    ':quantite'   => (int) $quantite,
                ]);
            }

            $db->commit();
            return ['id' => $idCommande, 'numeroCommande' => $numero];
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    public static function statutInitial(): int
    {
        $db = Flight::db();
        $id = $db->query(
            "SELECT id FROM status_commande WHERE libelle = 'cree' LIMIT 1"
        )->fetchColumn();
        if ($id === false) {
            $id = $db->query('SELECT id FROM status_commande ORDER BY id LIMIT 1')
                     ->fetchColumn();
        }
        if ($id === false) {
            throw new \RuntimeException('Aucun statut configuré.');
        }
        return (int) $id;
    }

    private static function genererNumeroUnique(): string
    {
        $db    = Flight::db();
        $check = $db->prepare('SELECT 1 FROM commandes WHERE numeroCommande = :n');
        for ($i = 0; $i < 5; $i++) {
            $numero = sprintf('CMD-%s-%04d', date('Ymd-His'), random_int(0, 9999));
            $check->execute([':n' => $numero]);
            if (!$check->fetchColumn()) {
                return $numero;
            }
        }
        throw new \RuntimeException('Numéro de commande introuvable.');
    }
}