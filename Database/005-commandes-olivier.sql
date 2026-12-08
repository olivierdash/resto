PRAGMA foreign_keys = ON;

CREATE TEMP TABLE spec_commandes(num TEXT, quand TEXT, email TEXT, tbl INTEGER);
INSERT INTO spec_commandes VALUES
    ('TEST-01', '2026-11-25 12:10:00', 'aina@resto.test', 1),
    ('TEST-02', '2026-11-25 19:40:00', 'hery@resto.test', 2),
    ('TEST-03', '2026-11-27 13:05:00', 'aina@resto.test', 3),
    ('TEST-04', '2026-11-28 20:15:00', 'hery@resto.test', 1),
    ('TEST-05', '2026-11-29 12:45:00', 'aina@resto.test', 4),
    ('TEST-06', '2026-12-01 13:30:00', 'hery@resto.test', 5),
    ('TEST-07', '2026-12-01 19:20:00', 'aina@resto.test', 2),
    ('TEST-08', '2026-12-02 12:25:00', 'hery@resto.test', 3),
    ('TEST-09', '2026-12-03 20:00:00', 'aina@resto.test', 1),
    ('TEST-10', '2026-12-04 13:15:00', 'hery@resto.test', 4),
    ('TEST-11', '2026-12-05 19:50:00', 'aina@resto.test', 5),
    ('TEST-12', '2026-12-06 12:35:00', 'hery@resto.test', 2),
    ('TEST-13', '2026-12-06 20:10:00', 'aina@resto.test', 3),
    ('TEST-14', '2026-12-07 13:00:00', 'hery@resto.test', 1),
    ('TEST-15', '2026-12-08 12:20:00', 'aina@resto.test', 4);

INSERT OR IGNORE INTO commandes
    (numeroCommande, idTable, idStatusCommande, idUtilisateur, dateCommande)
SELECT s.num,
       (SELECT id FROM tables WHERE numeroTable = s.tbl),
       (SELECT id FROM status_commande WHERE libelle = 'valide'),
       (SELECT id FROM utilisateurs WHERE email = s.email),
       s.quand
FROM spec_commandes s;

CREATE TEMP TABLE a_remplir AS
SELECT id, numeroCommande FROM commandes
WHERE numeroCommande LIKE 'TEST-%'
  AND id NOT IN (SELECT idCommande FROM ligne_commandes);

CREATE TEMP TABLE spec_lignes(num TEXT, plat TEXT, qte INTEGER);
INSERT INTO spec_lignes VALUES
    ('TEST-01','Poulet roti',2), ('TEST-01','Eau minerale',2),
    ('TEST-02','Poisson grille',1), ('TEST-02','Riz cantonais',1), ('TEST-02','Jus de fruits',2),
    ('TEST-03','Salade composee',2), ('TEST-03','Poulet roti',2), ('TEST-03','Gateau chocolat',2),
    ('TEST-04','Pizza',3), ('TEST-04','Eau minerale',3),
    ('TEST-05','Soupe du jour',1), ('TEST-05','Riz cantonais',2),
    ('TEST-06','Poisson grille',2), ('TEST-06','Jus de fruits',2),
    ('TEST-07','Poulet roti',1), ('TEST-07','Gateau chocolat',1), ('TEST-07','Eau minerale',1),
    ('TEST-08','Salade composee',1), ('TEST-08','Pizza',1),
    ('TEST-09','Poulet roti',3), ('TEST-09','Eau minerale',4), ('TEST-09','Jus de fruits',1),
    ('TEST-10','Riz cantonais',2), ('TEST-10','Soupe du jour',2),
    ('TEST-11','Poisson grille',1), ('TEST-11','Gateau chocolat',3),
    ('TEST-12','Pizza',2), ('TEST-12','Jus de fruits',2),
    ('TEST-13','Poulet roti',2), ('TEST-13','Salade composee',1), ('TEST-13','Eau minerale',2),
    ('TEST-14','Riz cantonais',1), ('TEST-14','Poisson grille',1), ('TEST-14','Eau minerale',1),
    ('TEST-15','Poulet roti',1), ('TEST-15','Pizza',1), ('TEST-15','Jus de fruits',1);

INSERT INTO ligne_commandes (idCommande, idHistorique_plat, quantite)
SELECT r.id,
       (SELECT h.id FROM historique_plat h
          JOIN plats p ON p.id = h.idPlat
         WHERE p.libelle = l.plat AND h.dateFin IS NULL
         ORDER BY h.id LIMIT 1),
       l.qte
FROM spec_lignes l
JOIN a_remplir r ON r.numeroCommande = l.num;