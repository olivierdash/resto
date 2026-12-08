<?php
namespace App\Models;

use Flight;

class CommandeModel
{
    // ─── Écriture (transaction pilotée par CommandeService) ──

    /**
     * Insère une commande + ses lignes dans une transaction.
     *
     * Le numeroCommande est passé 'PENDING' : le trigger AFTER INSERT
     * le remplace par 'CMD-YYYYMMDD-HHMMSS-000123' (suffixe = id).
     * Unicité garantie par construction, aucune boucle PHP.
     *
     * @param array<int,int> $lignes [idPlat => quantite]
     * @return array{id:int, numeroCommande:string}
     * @throws \RuntimeException si un plat n'a pas de prix courant
     * @throws \Throwable        sur erreur SQL (rollback automatique)
     */
    public static function enregistrer(
        array $lignes,
        int $idUtilisateur,
        int $idTable,
        int $idStatusCommande,
        ?int $idClient = null
    ): array {
        $db = Flight::db();
        $db->beginTransaction();

        try {
            $stmt = $db->prepare(
                'INSERT INTO commandes
                    (numeroCommande, idTable, idStatusCommande, idUtilisateur, idClient)
                 VALUES (:numero, :idTable, :idStatus, :idUtilisateur, :idClient)'
            );
            $stmt->execute([
                ':numero'        => 'PENDING',
                ':idTable'       => $idTable,
                ':idStatus'      => $idStatusCommande,
                ':idUtilisateur' => $idUtilisateur,
                ':idClient'      => $idClient,
            ]);
            $idCommande = (int) $db->lastInsertId();

            $stmtLigne = $db->prepare(
                'INSERT INTO ligne_commandes
                    (idCommande, idHistorique_plat, quantite)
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

            // Récupère le numéro final (mis à jour par le trigger,
            // visible dans la même transaction).
            $stmt = $db->prepare(
                'SELECT numeroCommande FROM commandes WHERE id = :id'
            );
            $stmt->execute([':id' => $idCommande]);
            $numero = (string) $stmt->fetchColumn();

            $db->commit();
            return ['id' => $idCommande, 'numeroCommande' => $numero];
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    // ─── Statuts ──────────────────────────────────────────

    /** Statut initial ("cree" en priorité, sinon premier id). */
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

    public static function statutParLibelle(string $libelle): ?int
    {
        $stmt = Flight::db()->prepare(
            'SELECT id FROM status_commande WHERE libelle = :l LIMIT 1'
        );
        $stmt->execute([':l' => $libelle]);
        $id = $stmt->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    public static function changerStatut(int $idCommande, int $idStatut): bool
    {
        $stmt = Flight::db()->prepare(
            'UPDATE commandes SET idStatusCommande = :idStatut WHERE id = :id'
        );
        return $stmt->execute([':idStatut' => $idStatut, ':id' => $idCommande]);
    }

    public static function find(int $id): ?array
    {
        $stmt = Flight::db()->prepare('SELECT * FROM commandes WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Recherche multi-critères (autocomplete, caisse, reporting).
     * Filtre par défaut : commandes encore ouvertes (statut 'cree').
     * Le statut suffit à savoir si la commande est payable : la fonction
     * ne dépend donc pas de la vue de paiement.
     *
     * @param string      $terme         motif sur numero/id/client/table
     * @param ?string     $dateDebut     date minimale (incluse), au format Y-m-d
     * @param ?string     $dateFin       date maximale (incluse), au format Y-m-d
     * @param ?int        $idClient      filtre exact
     * @param bool        $enAttenteOnly ne garder que les payables
     * @param int         $limite
     */
    public static function rechercher(
        string $terme = '',
        ?string $dateDebut = null,
        ?string $dateFin = null,
        ?int $idClient = null,
        bool $enAttenteOnly = true,
        int $limite = 20
    ): array {
        $sql = 'SELECT * FROM v_commandes WHERE 1=1';
        $params = [];

        if ($enAttenteOnly) {
            $sql .= " AND statut_libelle = 'cree'";
        }

        if ($terme !== '') {
            $sql .= ' AND (
                        numeroCommande      LIKE :terme
                     OR CAST(idCommande AS TEXT)  LIKE :terme
                     OR client_nom          LIKE :terme
                     OR client_prenom       LIKE :terme
                     OR CAST(numeroTable AS TEXT) = :termeExact
                  )';
            $params[':terme']      = '%' . $terme . '%';
            $params[':termeExact'] = $terme;
        }

        if ($dateDebut !== null && $dateDebut !== '') {
            $sql .= ' AND DATE(dateCommande) >= :dateDebut';
            $params[':dateDebut'] = $dateDebut;
        }

        if ($dateFin !== null && $dateFin !== '') {
            $sql .= ' AND DATE(dateCommande) <= :dateFin';
            $params[':dateFin'] = $dateFin;
        }

        if ($idClient !== null && $idClient > 0) {
            $sql .= ' AND idClient = :idClient';
            $params[':idClient'] = $idClient;
        }

        $sql .= ' ORDER BY dateCommande DESC LIMIT :limite';

        $stmt = Flight::db()->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limite', $limite, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Commande complète : entête (vue v_commandes), lignes, totaux
     * recalculés depuis les lignes, et paiement éventuel.
     */
    public static function findAvecLignes(int $id): ?array
    {
        $stmt = Flight::db()->prepare(
            'SELECT v.*, p.id AS idPaiement, p.idModePaiement
             FROM v_commandes v
             LEFT JOIN paiements p ON p.idCommande = v.id
             WHERE v.id = :id'
        );
        $stmt->execute([':id' => $id]);
        $cmd = $stmt->fetch();
        if (!$cmd) {
            return null;
        }

        $cmd['lignes'] = self::lignesDe($id);

        $total      = 0;
        $nbArticles = 0;
        foreach ($cmd['lignes'] as $ligne) {
            $total      += (int) $ligne['sous_total'];
            $nbArticles += (int) $ligne['quantite'];
        }

        $cmd['total']       = $total;
        $cmd['nb_articles'] = $nbArticles;
        $cmd['totaux']      = [
            'total'       => $total,
            'nb_articles' => $nbArticles,
        ];

        return $cmd;
    }

    public static function lignesDe(int $idCommande): array
    {
        $stmt = Flight::db()->prepare(
            'SELECT * FROM v_commande_lib
             WHERE idCommande = :id
             ORDER BY plat_libelle'
        );
        $stmt->execute([':id' => $idCommande]);
        return $stmt->fetchAll();
    }
}