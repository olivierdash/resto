-- ─── Utilisateurs + rôle résolu ────────────────────────────────
CREATE VIEW v_utilisateurs AS
SELECT u.id, u.nom, u.prenom, u.email,
       u.idRole, r.libelle AS role_libelle
FROM utilisateurs u
JOIN roles r ON r.id = u.idRole;

-- ─── Plats + catégorie + prix courant ──────────────────────────
CREATE VIEW v_plats AS
SELECT p.id, p.libelle, p.idCategorie, p.desactiver,
       c.libelle AS categorie_libelle,
       h.id   AS historique_id,
       h.prix AS prix
FROM plats p
JOIN categories c ON c.id = p.idCategorie
LEFT JOIN historique_plat h
       ON h.idPlat = p.id AND h.dateFin IS NULL;

-- ─── Historique des prix + libellé plat ────────────────────────
CREATE VIEW v_historique_plat AS
SELECT h.id, h.idPlat, p.libelle AS plat_libelle,
       h.prix, h.dateDebut, h.dateFin,
       CASE WHEN h.dateFin IS NULL THEN 1 ELSE 0 END AS est_actif
FROM historique_plat h
JOIN plats p ON p.id = h.idPlat;

CREATE VIEW v_commande_lib AS
SELECT
    -- ── Commande (identification + contexte service) ─────
    c.id            AS idCommande,
    c.numeroCommande,
    c.dateCommande,
    t.numeroTable,

    -- ── Ligne (montants figés à la commande) ─────────────
    vl.id           AS idLigne,
    vl.quantite,
    vl.prix,
    vl.sous_total,

    -- ── Plat & catégorie (affichage + regroupement stats) ─
    vl.idPlat,
    vl.plat_libelle,
    vl.categorie_libelle

FROM v_lignes_commande vl
JOIN commandes c           ON c.id  = vl.idCommande
JOIN tables t              ON t.id  = c.idTable;
-- ─── Lignes de commande : prix figé + sous-total ───────────────
CREATE VIEW v_lignes_commande AS
SELECT lc.id, lc.idCommande, lc.quantite,
       lc.idHistorique_plat,
       h.idPlat, h.prix,
       h.prix * lc.quantite AS sous_total,
       p.libelle   AS plat_libelle,
       c.id        AS idCategorie,
       c.libelle   AS categorie_libelle
FROM ligne_commandes lc
JOIN historique_plat h ON h.id = lc.idHistorique_plat
JOIN plats p           ON p.id = h.idPlat
JOIN categories c      ON c.id = p.idCategorie;

-- ─── Paiements : contexte complet ──────────────────────────────
CREATE VIEW v_paiements AS
SELECT p.id,
       p.idCommande,
       c.numeroCommande,
       c.dateCommande,
       t.numeroTable,
       p.idModePaiement,
       mp.libelle    AS mode_libelle,
       p.datePaiement,
       p.montant
FROM paiements p
JOIN commandes c           ON c.id  = p.idCommande
JOIN tables t              ON t.id  = c.idTable
JOIN mode_paiement mp      ON mp.id = p.idModePaiement;

-- ─── Commandes : entête + statut + client + totaux ─────────────
-- Vue générale, indépendante du paiement (recherche, reporting).
CREATE VIEW v_commandes AS
SELECT
    c.id                    AS id,
    c.id                    AS idCommande,
    c.numeroCommande,
    c.dateCommande,
    t.numeroTable,
    c.idClient,
    cl.nom                  AS client_nom,
    cl.prenom               AS client_prenom,
    cl.telephone            AS client_telephone,
    cl.email                AS client_email,
    sc.libelle              AS statut_libelle,
    COALESCE(tot.total, 0)  AS total,
    COALESCE(tot.nb_articles, 0) AS nb_articles
FROM commandes c
JOIN tables t                   ON t.id  = c.idTable
JOIN status_commande sc         ON sc.id = c.idStatusCommande
LEFT JOIN clients cl            ON cl.id = c.idClient
LEFT JOIN (
    SELECT lc.idCommande,
           SUM(h.prix * lc.quantite) AS total,
           SUM(lc.quantite)          AS nb_articles
    FROM ligne_commandes lc
    JOIN historique_plat h ON h.id = lc.idHistorique_plat
    GROUP BY lc.idCommande
) tot ON tot.idCommande = c.id;

-- ─── Commandes : contexte de paiement (1 ligne / commande) ─────
-- Alimente le détail de la page d'encaissement.
CREATE VIEW v_commandes_paiement AS
SELECT
    v.*,
    p.id  AS idPaiement,
    p.idModePaiement
FROM v_commandes v
LEFT JOIN paiements p ON p.idCommande = v.id;