-- Tables physiques
INSERT INTO tables (numeroTable) VALUES (1), (2), (3), (4), (5);

-- Prix courant (dateFin NULL) pour chaque plat existant
INSERT INTO historique_plat (idPlat, prix, dateDebut, dateFin)
SELECT id, 1000, DATE('now'), NULL FROM plats;