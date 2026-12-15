<?php

namespace App\Models;

use Flight;

class PlatModel
{
    public static function allFlat(bool $onlyActive = false): array
    {
        $sql = 'SELECT * FROM v_plats';
        if ($onlyActive) {
            $sql .= ' WHERE desactiver = 0';
        }
        $sql .= ' ORDER BY libelle';
        return Flight::db()->query($sql)->fetchAll();
    }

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
        $stmt = Flight::db()->prepare('SELECT * FROM v_plats WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public static function existsByLibelle(string $libelle, ?int $excludeId = null): bool
    {
        $sql = 'SELECT 1 FROM plats WHERE LOWER(libelle) = LOWER(:libelle)';
        $params = [':libelle' => $libelle];
        if ($excludeId !== null) {
            $sql .= ' AND id <> :id';
            $params[':id'] = $excludeId;
        }
        $stmt = Flight::db()->prepare($sql);
        $stmt->execute($params);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * Crée un plat et retourne son id.
     * @throws \InvalidArgumentException si les données métier sont invalides.
     * @throws \PDOException en cas d'erreur SQL inattendue.
     */
    public static function create(string $libelle, int $idCategorie, int $prix, bool $desactiver = false): int
    {
        $libelle = trim($libelle);
        if ($libelle === '') {
            throw new \InvalidArgumentException('Le libellé du plat est obligatoire.');
        }
        if ($prix <= 0) {
            throw new \InvalidArgumentException('Le prix du plat doit être strictement supérieur à 0.');
        }
        if ($idCategorie <= 0 || CategoryModel::find($idCategorie) === null) {
            throw new \InvalidArgumentException('La catégorie sélectionnée est invalide.');
        }
        if (self::existsByLibelle($libelle)) {
            throw new \InvalidArgumentException("Le nom de plat « {$libelle} » est déjà utilisé.");
        }

        $sql = 'INSERT INTO plats (libelle, idCategorie, prix, desactiver)
                VALUES (:libelle, :idCategorie, :prix, :desactiver)';
        $stmt = Flight::db()->prepare($sql);
        $stmt->execute([
            ':libelle'     => $libelle,
            ':idCategorie' => $idCategorie,
            ':prix'        => $prix,
            ':desactiver'  => $desactiver ? 1 : 0,
        ]);
        return (int) Flight::db()->lastInsertId();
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
        $existant = self::find($id);
        if ($existant === null) {
            throw new \InvalidArgumentException('Plat introuvable.');
        }

        $fields = [];
        $params = [':id' => $id];

        if (array_key_exists('libelle', $data)) {
            $libelle = trim((string) $data['libelle']);
            if ($libelle === '') {
                throw new \InvalidArgumentException('Le libellé du plat est obligatoire.');
            }
            if (self::existsByLibelle($libelle, $id)) {
                throw new \InvalidArgumentException("Le nom de plat « {$libelle} » est déjà utilisé.");
            }
            $fields[] = 'libelle = :libelle';
            $params[':libelle'] = $libelle;
        }
        if (array_key_exists('idCategorie', $data)) {
            $idCategorie = (int) $data['idCategorie'];
            if ($idCategorie <= 0 || CategoryModel::find($idCategorie) === null) {
                throw new \InvalidArgumentException('La catégorie sélectionnée est invalide.');
            }
            $fields[] = 'idCategorie = :idCategorie';
            $params[':idCategorie'] = $idCategorie;
        }
        if (array_key_exists('desactiver', $data)) {
            $fields[] = 'desactiver = :desactiver';
            $params[':desactiver'] = $data['desactiver'] ? 1 : 0;
        }
        if (array_key_exists('prix', $data)) {
            $prix = (int) $data['prix'];
            if ($prix <= 0) {
                throw new \InvalidArgumentException('Le prix du plat doit être strictement supérieur à 0.');
            }
            $fields[] = 'prix = :prix';
            $params[':prix'] = $prix;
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
