INSERT INTO categories (libelle) VALUES ('Entrees'), ('Plats'), ('Boissons');

INSERT INTO plats (libelle, idCategorie) VALUES
    ('Salade', 1),
    ('Pizza', 2),
    ('Jus d orange', 3);

INSERT INTO historique_plat (idPlat, prix, dateDebut) VALUES
    (1, 6000, '2026-01-01'),
    (2, 12000, '2026-01-01'),
    (3, 3000, '2026-01-01');