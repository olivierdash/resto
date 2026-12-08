<?php
namespace App\Models;

use Flight;

class PaiementModel
{

    public static function modes(): array
    {
        return Flight::db()
            ->query('SELECT id, libelle FROM mode_paiement ORDER BY libelle')
            ->fetchAll();
    }

    public static function findModeById(int $id): bool
    {
        $stmt = Flight::db()->prepare('SELECT 1 FROM mode_paiement WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return (bool) $stmt->fetchColumn();
    }

    public static function enregistrer(
        int $idCommande,
        int $idModePaiement,
        int $montant
    ): int {
        $stmt = Flight::db()->prepare(
            'INSERT INTO paiements (idCommande, idModePaiement, montant)
             VALUES (:idCommande, :idMode, :montant)'
        );
        $stmt->execute([
            ':idCommande' => $idCommande,
            ':idMode'     => $idModePaiement,
            ':montant'    => $montant,
        ]);
        return (int) Flight::db()->lastInsertId();
    }

    public static function find(int $id): ?array
    {
        $stmt = Flight::db()->prepare('SELECT * FROM v_paiements WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public static function totalEncaisse(?string $debut = null, ?string $fin = null): int
    {
        $sql    = 'SELECT COALESCE(SUM(montant), 0) FROM v_paiements WHERE 1=1';
        $params = [];

        if ($debut !== null) {
            $sql .= ' AND DATE(datePaiement) >= :debut';
            $params[':debut'] = $debut;
        }
        if ($fin !== null) {
            $sql .= ' AND DATE(datePaiement) <= :fin';
            $params[':fin'] = $fin;
        }

        $stmt = Flight::db()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }
}