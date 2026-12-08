<?php

namespace App\Models;

use Flight;

class CategoryModel
{
    /**
     * Retourne toutes les catégories.
     */
    public static function all(): array
    {
        return Flight::db()
            ->query('SELECT * FROM categories ORDER BY libelle')
            ->fetchAll();
    }

    /**
     * Retourne une catégorie par son id, ou null.
     */
    public static function find(int $id): ?array
    {
        $stmt = Flight::db()->prepare('SELECT * FROM categories WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Retourne une catégorie par son libellé, ou null.
     */
    public static function findByLibelle(string $libelle): ?array
    {
        $stmt = Flight::db()->prepare('SELECT * FROM categories WHERE libelle = :libelle');
        $stmt->execute([':libelle' => $libelle]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Crée une catégorie et retourne son id.
     * @throws \PDOException si le libellé existe déjà (contrainte UNIQUE).
     */
    public static function create(string $libelle): int
    {
        if(self::findByLibelle($libelle) !== null) {
            throw new \PDOException("La catégorie « {$libelle} » existe déjà.");
        }
        $stmt = Flight::db()->prepare('INSERT INTO categories (libelle) VALUES (:libelle)');
        $stmt->execute([':libelle' => $libelle]);
        return (int) Flight::db()->lastInsertId();
    }

}