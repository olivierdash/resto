INSERT OR IGNORE INTO utilisateurs (nom, prenom, idRole, email, mdp) VALUES
    ('Rakoto',  'Jean', (SELECT id FROM roles WHERE libelle = 'manager'),
     'manager@resto.test', '$2y$10$ugrHc8NAkxUHkDl440fWzOtxn3Y3EfCLr7DrxruY0CGttqKWu6KOa'),
    ('Rabe',    'Aina', (SELECT id FROM roles WHERE libelle = 'employe'),
     'aina@resto.test',    '$2y$10$ugrHc8NAkxUHkDl440fWzOtxn3Y3EfCLr7DrxruY0CGttqKWu6KOa'),
    ('Randria', 'Hery', (SELECT id FROM roles WHERE libelle = 'employe'),
     'hery@resto.test',    '$2y$10$ugrHc8NAkxUHkDl440fWzOtxn3Y3EfCLr7DrxruY0CGttqKWu6KOa');