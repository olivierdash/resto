CREATE TRIGGER trg_plat_insert_historique
AFTER INSERT ON plats
BEGIN
    INSERT INTO historique_plat (idPlat, prix, dateDebut)
    VALUES (NEW.id, NEW.prix, CURRENT_TIMESTAMP);
END;

CREATE TRIGGER trg_plat_update_historique
AFTER UPDATE OF prix ON plats
WHEN OLD.prix <> NEW.prix
BEGIN
    -- 1. Fermer l'historique courant
    UPDATE historique_plat
       SET dateFin = CURRENT_TIMESTAMP
     WHERE idPlat = NEW.id AND dateFin IS NULL;

    -- 2. Insérer la nouvelle ligne
    INSERT INTO historique_plat (idPlat, prix, dateDebut)
    VALUES (NEW.id, NEW.prix, CURRENT_TIMESTAMP);
END;

CREATE TRIGGER trg_commandes_numero_unique
AFTER INSERT ON commandes
WHEN NEW.numeroCommande = 'PENDING'
BEGIN
    UPDATE commandes
    SET numeroCommande = 'CMD-'
        || strftime('%Y%m%d-%H%M%S', NEW.dateCommande)
        || '-'
        || printf('%06d', NEW.id)
    WHERE id = NEW.id;
END;