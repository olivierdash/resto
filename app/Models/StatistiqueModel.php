<?php

namespace App\Models;

class StatistiqueModel
{
    // Filtre commun pour ne prendre que les commandes validées (id 2)
    private static function getWhereClause(string $dateDebut, string $dateFin): array
    {
        $where = "WHERE c.idStatusCommande = 2";
        $params = [];

        if (!empty($dateDebut)) {
            $where .= " AND date(c.dateCommande) >= date(?)";
            $params[] = $dateDebut;
        }
        if (!empty($dateFin)) {
            $where .= " AND date(c.dateCommande) <= date(?)";
            $params[] = $dateFin;
        }
        return ['where' => $where, 'params' => $params];
    }

    public static function getChiffreAffaires(string $dateDebut = '', string $dateFin = ''): float
    {
        $db = \Flight::db();
        $filtre = self::getWhereClause($dateDebut, $dateFin);
        // On utilise les paiements pour le CA réel
        $sql = "SELECT SUM(p.montant) FROM paiements p 
                JOIN commandes c ON p.idCommande = c.id 
                {$filtre['where']}";
        $stmt = $db->prepare($sql);
        $stmt->execute($filtre['params']);
        return (float) $stmt->fetchColumn() ?: 0.0;
    }

    public static function getNombreCommandes(string $dateDebut = '', string $dateFin = ''): int
    {
        $db = \Flight::db();
        $filtre = self::getWhereClause($dateDebut, $dateFin);
        $sql = "SELECT COUNT(c.id) FROM commandes c {$filtre['where']}";
        $stmt = $db->prepare($sql);
        $stmt->execute($filtre['params']);
        return (int) $stmt->fetchColumn();
    }

    public static function getPanierMoyen(string $dateDebut = '', string $dateFin = ''): float
    {
        $ca = self::getChiffreAffaires($dateDebut, $dateFin);
        $nb = self::getNombreCommandes($dateDebut, $dateFin);
        return $nb > 0 ? $ca / $nb : 0.0;
    }

    public static function getTopPlats(string $dateDebut = '', string $dateFin = '', int $limit = 5): array
    {
        $db = \Flight::db();
        $filtre = self::getWhereClause($dateDebut, $dateFin);
        $sql = "SELECT pl.libelle, SUM(lc.quantite) as total_vendu 
                FROM ligne_commandes lc
                JOIN historique_plat hp ON lc.idHistorique_plat = hp.id
                JOIN plats pl ON hp.idPlat = pl.id
                JOIN commandes c ON lc.idCommande = c.id
                {$filtre['where']}
                GROUP BY pl.id
                ORDER BY total_vendu DESC
                LIMIT {$limit}";
        $stmt = $db->prepare($sql);
        $stmt->execute($filtre['params']);
        return $stmt->fetchAll();
    }

    public static function getVentesParEmploye(string $dateDebut = '', string $dateFin = ''): array
    {
        $db = \Flight::db();
        $filtre = self::getWhereClause($dateDebut, $dateFin);
        $sql = "SELECT u.nom, u.prenom, SUM(p.montant) as total 
                FROM paiements p
                JOIN commandes c ON p.idCommande = c.id
                JOIN utilisateurs u ON c.idUtilisateur = u.id
                {$filtre['where']}
                GROUP BY u.id
                ORDER BY total DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute($filtre['params']);
        return $stmt->fetchAll();
    }

    public static function getVentesParCategorie(string $dateDebut = '', string $dateFin = ''): array
    {
        $db = \Flight::db();
        $filtre = self::getWhereClause($dateDebut, $dateFin);
        $sql = "SELECT cat.libelle, SUM(lc.quantite * hp.prix) as total 
                FROM ligne_commandes lc
                JOIN historique_plat hp ON lc.idHistorique_plat = hp.id
                JOIN plats pl ON hp.idPlat = pl.id
                JOIN categories cat ON pl.idCategorie = cat.id
                JOIN commandes c ON lc.idCommande = c.id
                {$filtre['where']}
                GROUP BY cat.id
                ORDER BY total DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute($filtre['params']);
        return $stmt->fetchAll();
    }

    // Liste détaillée avec pagination (Besoin 4)
    public static function getCommandesDetaillees(
        string $dateDebut = '',
        string $dateFin = '',
        string $statut = '',
        int $limit = 20,
        int $offset = 0
    ): array {
        $db = \Flight::db();

        $where  = "WHERE 1 = 1";
        $params = [];

        if ($statut !== '') {
            $where   .= " AND s.libelle = ?";
            $params[] = $statut;
        }
        if ($dateDebut !== '') {
            $where   .= " AND date(c.dateCommande) >= date(?)";
            $params[] = $dateDebut;
        }
        if ($dateFin !== '') {
            $where   .= " AND date(c.dateCommande) <= date(?)";
            $params[] = $dateFin;
        }

        $sql = "SELECT c.numeroCommande, c.dateCommande, t.numeroTable,
                       u.nom, u.prenom, s.libelle AS statut,
                       (SELECT SUM(p.montant) FROM paiements p WHERE p.idCommande = c.id) AS montant,
                       (SELECT GROUP_CONCAT(pl.libelle || ' x' || lc.quantite, ', ')
                          FROM ligne_commandes lc
                          JOIN historique_plat hp ON hp.id = lc.idHistorique_plat
                          JOIN plats pl ON pl.id = hp.idPlat
                         WHERE lc.idCommande = c.id) AS detail
                FROM commandes c
                JOIN tables t ON c.idTable = t.id
                JOIN utilisateurs u ON c.idUtilisateur = u.id
                JOIN status_commande s ON c.idStatusCommande = s.id
                {$where}
                ORDER BY c.dateCommande DESC
                LIMIT " . (int) $limit . " OFFSET " . (int) $offset;
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    public static function getCaParPeriode(string $granularite, string $dateDebut = '', string $dateFin = ''): array
    {
        $formats = [
            'jour'    => '%Y-%m-%d',
            'semaine' => '%Y-S%W',
            'mois'    => '%Y-%m',
        ];
        $format = $formats[$granularite] ?? $formats['jour'];

        $db = \Flight::db();
        $filtre = self::getWhereClause($dateDebut, $dateFin);
        $sql = "SELECT strftime('{$format}', c.dateCommande) AS periode,
                       SUM(p.montant) AS total,
                       COUNT(DISTINCT c.id) AS nb_commandes
                FROM paiements p
                JOIN commandes c ON p.idCommande = c.id
                {$filtre['where']}
                GROUP BY periode
                ORDER BY periode";
        $stmt = $db->prepare($sql);
        $stmt->execute($filtre['params']);
        return $stmt->fetchAll();
    }
}
