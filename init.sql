CREATE TABLE role (
    id SERIAL PRIMARY KEY,
    nom VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE utilisateur (
    id SERIAL PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    role_id INTEGER NOT NULL REFERENCES role(id)
);

CREATE TABLE categorie (
    id SERIAL PRIMARY KEY,
    nom VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE plat (
    id SERIAL PRIMARY KEY,
    nom VARCHAR(150) NOT NULL,
    id_categorie FOREIGN KEY INTEGER NOT NULL REFERENCES categorie(id),
    disponible BOOLEAN NOT NULL DEFAULT TRUE
);

CREATE TABLE historique_plat (
    id SERIAL PRIMARY KEY,
    id_plat FOREIGN KEY INTEGER NOT NULL REFERENCES plat(id),
    prix NUMERIC(12, 2) NOT NULL,
    date_debut TIMESTAMP NOT NULL DEFAULT NOW()
);

CREATE TABLE statut_commande (
    id SERIAL PRIMARY KEY,
    nom VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE commande (
    id SERIAL PRIMARY KEY,
    id_utilisateur FOREIGN KEY INTEGER NOT NULL REFERENCES utilisateur(id),
    numero_table INTEGER NOT NULL,
    statut_id FOREIGN KEY INTEGER NOT NULL REFERENCES statut_commande(id),
    date_commande TIMESTAMP NOT NULL DEFAULT NOW()
);

CREATE TABLE ligne_commande (
    id SERIAL PRIMARY KEY,
    id_commande FOREIGN KEY INTEGER NOT NULL REFERENCES commande(id),
    id_historique_plat FOREIGN KEY INTEGER NOT NULL REFERENCES historique_plat(id),
    quantite INTEGER NOT NULL
);

CREATE TABLE paiement (
    id SERIAL PRIMARY KEY,
    id_commande FOREIGN KEY INTEGER NOT NULL REFERENCES commande(id),
    mode_paiement VARCHAR(30) NOT NULL,
    montant NUMERIC(12, 2) NOT NULL,
    date_paiement TIMESTAMP NOT NULL DEFAULT NOW()
);