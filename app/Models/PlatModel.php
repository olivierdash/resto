<?php

namespace App\Models;

use Flight;

class PlatModel
{

    public static function all(): array
    {
        $sql = 'SELECT c.id      AS categorie_id,
                   c.libelle AS categorie_libelle,
                   p.id      AS plat_id,
                   p.libelle AS plat_libelle,
                   p.desactiver
            FROM categories c
            LEFT JOIN plats p ON p.idCategorie = c.id';
        $sql .= ' ORDER BY c.libelle, p.libelle';

        $rows = Flight::db()->query($sql)->fetchAll();

        $grouped = [];
        foreach ($rows as $row) {
            $idCat = (int) $row['categorie_id'];

            // Crée l'entrée catégorie au premier passage (même si elle est vide)
            if (!isset($grouped[$idCat])) {
                $grouped[$idCat] = [
                    'idCategorie'       => $idCat,
                    'categorie_libelle' => $row['categorie_libelle'],
                    'plats'             => [],
                ];
            }

            // Catégorie vide : rien de plus à ajouter
            if ($row['plat_id'] === null) {
                continue;
            }

            // Le plat ne porte que ses propres champs
            $grouped[$idCat]['plats'][] = [
                'id'         => (int) $row['plat_id'],
                'libelle'    => $row['plat_libelle'],
                'desactiver' => (int) $row['desactiver'],
            ];
        }

        return $grouped;
    }
    /**
     * Retourne un plat par son id (avec le libellé de sa catégorie), ou null.
     */
    public static function find(int $id): ?array
    {
        $sql = 'SELECT p.*, c.libelle AS categorie_libelle
                FROM plats p
                JOIN categories c ON c.id = p.idCategorie
                WHERE p.id = :id';
        $stmt = Flight::db()->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Crée un plat et retourne son id.
     * @throws \PDOException si le libellé existe déjà ou si la catégorie n'existe pas.
     */
    public static function create(string $libelle, int $idCategorie, bool $desactiver = false): int
    {
        $sql = 'INSERT INTO plats (libelle, idCategorie, desactiver)
                VALUES (:libelle, :idCategorie, :desactiver)';
        $stmt = Flight::db()->prepare($sql);
        $stmt->execute([
            ':libelle'     => $libelle,
            ':idCategorie' => $idCategorie,
            ':desactiver'  => $desactiver ? 1 : 0,
        ]);
        return (int) Flight::db()->lastInsertId();
    }

    public static function findWithPrix(int $id): ?array
    {
        $sql = 'SELECT p.*, c.libelle AS categorie_libelle,
                       h.id AS historique_id, h.prix
                FROM plats p
                JOIN categories c ON c.id = p.idCategorie
                LEFT JOIN historique_plat h
                       ON h.idPlat = p.id AND h.dateFin IS NULL
                WHERE p.id = :id
                LIMIT 1';
        $stmt = Flight::db()->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function historiqueCourant(int $idPlat): ?array
    {
        $stmt = Flight::db()->prepare(
            'SELECT id, prix FROM historique_plat
             WHERE idPlat = :id AND dateFin IS NULL
             ORDER BY dateDebut DESC LIMIT 1'
        );
        $stmt->execute([':id' => $idPlat]);
        $row = $stmt->fetch();
        return $row ? ['id' => (int) $row['id'], 'prix' => (int) $row['prix']] : null;
    }

    /**
     * Met à jour un plat (mise à jour partielle possible).
     */
    public static function update(int $id, array $data): bool
    {
        $fields = [];
        $params = [':id' => $id];

        if (array_key_exists('libelle', $data)) {
            $fields[] = 'libelle = :libelle';
            $params[':libelle'] = $data['libelle'];
        }
        if (array_key_exists('idCategorie', $data)) {
            $fields[] = 'idCategorie = :idCategorie';
            $params[':idCategorie'] = $data['idCategorie'];
        }
        if (array_key_exists('desactiver', $data)) {
            $fields[] = 'desactiver = :desactiver';
            $params[':desactiver'] = $data['desactiver'] ? 1 : 0;
        }

        if (empty($fields)) {
            return false; // Rien à mettre à jour
        }

        $sql = 'UPDATE plats SET ' . implode(', ', $fields) . ' WHERE id = :id';
        $stmt = Flight::db()->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Désactive un plat (soft delete).
     */
    public static function desactiver(int $id): bool
    {
        $stmt = Flight::db()->prepare('UPDATE plats SET desactiver = 1 WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }
}
