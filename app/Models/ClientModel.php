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
            'INSERT INTO clients (nom, prenom, telephone, email)
         VALUES (:nom, :prenom, :tel, :email)'
        );
        $stmt->execute([
            ':nom'    => $nom,
            ':prenom' => isset($data['prenom'])    ? trim((string) $data['prenom']) : null,
            ':tel'    => $data['telephone'] ?? null,
            ':email'  => $data['email']     ?? null,
        ]);
        return (int) Flight::db()->lastInsertId();
    }

    /**
     * Recherche paginée de clients (filtrage, tri et pagination gérés par SQLite).
     *
     * @param array{terme?: string, page?: int, limite?: int, sort?: string, dir?: string} $filtres
     * @return array{clients: array, total: int, page: int, pages: int, sort: string, dir: string}
     */
    public static function rechercher(array $filtres = []): array
    {
        $terme  = trim((string) ($filtres['terme']  ?? ''));
        $page   = max(1, (int) ($filtres['page']    ?? 1));
        $limite = max(1, (int) ($filtres['limite']  ?? 15));
        $offset = ($page - 1) * $limite;

        $colonnesTri = [
            'id'        => 'id',
            'nom'       => 'nom',
            'prenom'    => 'prenom',
            'telephone' => 'telephone',
            'email'     => 'email',
        ];
        $sort = (string) ($filtres['sort'] ?? 'nom');
        if (!isset($colonnesTri[$sort])) {
            $sort = 'nom';
        }
        $dir = strtolower((string) ($filtres['dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';

        $where  = 'WHERE 1=1';
        $params = [];

        if ($terme !== '') {
            $where .= ' AND (
                CAST(id AS TEXT) LIKE :terme
                OR nom LIKE :terme
                OR prenom LIKE :terme
                OR telephone LIKE :terme
                OR email LIKE :terme
            )';
            $params[':terme'] = '%' . $terme . '%';
        }

        // 1. Compter le nombre total de résultats (pour la pagination)
        $countSql = "SELECT COUNT(*) FROM clients $where";
        $stmt = Flight::db()->prepare($countSql);
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();

        $pages = max(1, (int) ceil($total / $limite));
        // Si la page demandée est supérieure au nombre de pages (ex: après une recherche)
        if ($page > $pages) {
            $page = $pages;
            $offset = ($page - 1) * $limite;
        }

        // 2. Récupérer uniquement la page courante (tri whiteliste)
        $orderBy = $colonnesTri[$sort] . ' ' . $dir;
        if ($sort !== 'nom') {
            $orderBy .= ', nom ASC, prenom ASC';
        } elseif ($dir === 'ASC') {
            $orderBy .= ', prenom ASC';
        } else {
            $orderBy .= ', prenom DESC';
        }

        $sql = "SELECT * FROM clients $where ORDER BY $orderBy LIMIT :limite OFFSET :offset";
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
            'sort'    => $sort,
            'dir'     => strtolower($dir),
        ];
    }
}
