<?php

namespace App\Models;

use Flight;

class TableModel
{
    public static function all(): array
    {
        return Flight::db()
            ->query('SELECT * FROM tables ORDER BY numeroTable')
            ->fetchAll();
    }

    public static function exists(int $id): bool
    {
        $stmt = Flight::db()->prepare('SELECT 1 FROM tables WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return (bool) $stmt->fetchColumn();
    }
}