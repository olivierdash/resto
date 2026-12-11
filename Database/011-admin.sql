-- Ajout du rôle admin
INSERT OR IGNORE INTO roles (id, libelle) VALUES (3, 'admin');

-- Statut actif/inactif pour les utilisateurs
ALTER TABLE utilisateurs ADD COLUMN actif INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1));

-- Recréer la vue utilisateurs pour exposer "actif"
DROP VIEW IF EXISTS v_utilisateurs;
CREATE VIEW v_utilisateurs AS
SELECT u.id, u.nom, u.prenom, u.email,
       u.idRole, r.libelle AS role_libelle,
       u.actif
FROM utilisateurs u
JOIN roles r ON r.id = u.idRole;

INSERT OR IGNORE INTO utilisateurs (nom, prenom, idRole, email, mdp)
VALUES (
    'Admin',
    'Super',
    1,
    'admin@example.com',
    '$2b$12$abcdefghijklmnopqrstuvwxyz0123456789ABCDEFGHIJKLMNOPQRSTUV'
);

-- Mdp = Admin@2024!

 update utilisateurs set mdp = '$2y$10$ugrHc8NAkxUHkDl440fWzOtxn3Y3EfCLr7DrxruY0CGttqKWu6KOa',idRole = 3 where email = admin@example.com;