PRAGMA foreign_keys = ON;

CREATE TABLE roles(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle TEXT NOT NULL
);

CREATE TABLE utilisateurs(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    prenom TEXT NOT NULL,
    idRole INTEGER NOT NULL,
    email TEXT NOT NULL UNIQUE,
    mdp TEXT NOT NULL,
    FOREIGN KEY (idRole) REFERENCES roles(id)
);

CREATE TABLE categories(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle TEXT NOT NULL UNIQUE
);

CREATE TABLE plats(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle TEXT NOT NULL UNIQUE,
    idCategorie INTEGER NOT NULL,
    prix INTEGER NOT NULL CHECK (prix > 0),
    desactiver INTEGER NOT NULL DEFAULT 0 CHECK (desactiver IN (0, 1)),
    FOREIGN KEY (idCategorie) REFERENCES categories(id)
);

CREATE TABLE historique_plat(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    idPlat INTEGER NOT NULL,
    prix INTEGER CONSTRAINT chk_prix_positif CHECK (prix > 0) NOT NULL,
    dateDebut TEXT NOT NULL,
    dateFin TEXT,
    FOREIGN KEY (idPlat) REFERENCES plats(id)
);

CREATE TABLE status_commande(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle TEXT UNIQUE NOT NULL
);

CREATE TABLE tables(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    numeroTable INTEGER UNIQUE NOT NULL
);

CREATE TABLE commandes(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    numeroCommande TEXT UNIQUE NOT NULL,
    idTable INTEGER NOT NULL,
    idStatusCommande INTEGER NOT NULL,
    idUtilisateur INTEGER NOT NULL,
    dateCommande TEXT DEFAULT CURRENT_TIMESTAMP NOT NULL,
    FOREIGN KEY (idTable) REFERENCES tables(id),
    FOREIGN KEY (idStatusCommande) REFERENCES status_commande(id),
    FOREIGN KEY (idUtilisateur) REFERENCES utilisateurs(id)
);

CREATE TABLE ligne_commandes(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    idCommande INTEGER NOT NULL,
    idHistorique_plat INTEGER NOT NULL,
    quantite INTEGER CONSTRAINT chk_qte_positif CHECK (quantite > 0) NOT NULL,
    FOREIGN KEY (idCommande) REFERENCES commandes(id),
    FOREIGN KEY (idHistorique_plat) REFERENCES historique_plat(id)
);

CREATE TABLE mode_paiement(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle TEXT NOT NULL UNIQUE
);

CREATE TABLE paiements(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    idCommande INTEGER NOT NULL,
    idModePaiement INTEGER NOT NULL,
    datePaiement TEXT DEFAULT CURRENT_TIMESTAMP NOT NULL,
    montant INTEGER NOT NULL CONSTRAINT chk_montant_positif CHECK (montant > 0),
    FOREIGN KEY (idCommande) REFERENCES commandes(id),
    FOREIGN KEY (idModePaiement) REFERENCES mode_paiement(id)
);

CREATE TABLE tentatives_connexion(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT NOT NULL,
    dateTentative TEXT DEFAULT CURRENT_TIMESTAMP NOT NULL
);

CREATE INDEX idx_tentatives_email ON tentatives_connexion(email);

CREATE INDEX idx_commandes_date ON commandes(dateCommande);

CREATE INDEX idx_commandes_utilisateur ON commandes(idUtilisateur);

CREATE INDEX idx_lignes_commande ON ligne_commandes(idCommande);

CREATE INDEX idx_paiements_commande ON paiements(idCommande);

CREATE INDEX idx_historique_plat ON historique_plat(idPlat);

INSERT INTO
    roles (libelle)
VALUES
    ('employe'),
    ('manager');

INSERT INTO
    status_commande (libelle)
VALUES
    ('cree'),
    ('valide'),
    ('annulee');

INSERT INTO
    mode_paiement (libelle)
VALUES
    ('especes'),
    ('mobile_money'),
    ('carte');