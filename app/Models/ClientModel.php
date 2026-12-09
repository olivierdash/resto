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

    public static function creer(array $data): int
    {
        $nom = trim((string) ($data['nom'] ?? ''));
        if ($nom === '') {
            throw new \InvalidArgumentException('nom requis.');
        }

        $stmt = Flight::db()->prepare(
            'INSERT INTO clients (nom, prenom, telephone, email, mdp)
         VALUES (:nom, :prenom, :tel, :email, :mdp)'
        );
        $stmt->execute([
            ':nom'    => $nom,
            ':prenom' => isset($data['prenom'])    ? trim((string) $data['prenom']) : null,
            ':tel'    => $data['telephone'] ?? null,
            ':email'  => $data['email']     ?? null,
            ':mdp'    => $data['mdp']       ?? null,
        ]);
        return (int) Flight::db()->lastInsertId();
    }

    /**
     * Recherche paginée de clients (filtrage et pagination gérés par SQLite).
     * 
     * @param array{terme?: string, page?: int, limite?: int} $filtres
     * @return array{clients: array, total: int, page: int, pages: int}
     */
    public static function rechercher(array $filtres = []): array
    {
        $terme  = trim((string) ($filtres['terme']  ?? ''));
        $page   = max(1, (int) ($filtres['page']    ?? 1));
        $limite = max(1, (int) ($filtres['limite']  ?? 15));
        $offset = ($page - 1) * $limite;

        $where  = 'WHERE 1=1';
        $params = [];

        if ($terme !== '') {
            $where .= ' AND (nom LIKE :terme OR prenom LIKE :terme 
                      OR telephone LIKE :terme OR email LIKE :terme)';
            $params[':terme'] = '%' . $terme . '%';
        }

        // 1. Compter le nombre total de résultats (pour la pagination)
        $countSql = "SELECT COUNT(*) FROM clients $where";
        $stmt = Flight::db()->prepare($countSql);
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();

        $pages = (int) ceil($total / $limite);
        // Si la page demandée est supérieure au nombre de pages (ex: après une recherche)
        if ($page > $pages && $pages > 0) {
            $page = $pages;
            $offset = ($page - 1) * $limite;
        }

        // 2. Récupérer uniquement la page courante
        $sql = "SELECT * FROM clients $where ORDER BY nom, prenom LIMIT :limite OFFSET :offset";
        $stmt = Flight::db()->prepare($sql);

        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limite', $limite, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();

        return [
            'clients' => $stmt->fetchAll(),
            'total'   => $total,
            'page'    => $page,
            'pages'   => $pages,
        ];
    }
}
