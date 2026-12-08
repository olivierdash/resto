CREATE TABLE clients(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    prenom TEXT,
    telephone TEXT,
    email TEXT
);

CREATE INDEX idx_clients_nom    ON clients(nom);
CREATE INDEX idx_clients_prenom ON clients(prenom);

-- Lien vers la commande (nullable : commande sans client identifié possible)
ALTER TABLE commandes ADD COLUMN idClient INTEGER REFERENCES clients(id);
CREATE INDEX idx_commandes_client ON commandes(idClient);