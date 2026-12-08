<?php
namespace App\Models;

use Flight;

class ClientModel
{
    public static function all(): array
    {
        return Flight::db()
            ->query('SELECT * FROM clients ORDER BY nom, prenom')
            ->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Flight::db()->prepare('SELECT * FROM clients WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public static function creer(
        string $nom, ?string $prenom = null,
        ?string $telephone = null, ?string $email = null
    ): int {
        $stmt = Flight::db()->prepare(
            'INSERT INTO clients (nom, prenom, telephone, email)
             VALUES (:nom, :prenom, :tel, :email)'
        );
        $stmt->execute([
            ':nom'    => trim($nom),
            ':prenom' => $prenom ? trim($prenom) : null,
            ':tel'    => $telephone ?: null,
            ':email'  => $email ?: null,
        ]);
        return (int) Flight::db()->lastInsertId();
    }
}