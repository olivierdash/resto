CREATE OR REPLACE FUNCTION fn_historiser_prix_plat()
RETURNS TRIGGER AS $$
BEGIN
    IF TG_OP = 'INSERT' THEN
        INSERT INTO historique_plat (id_plat, prix) VALUES (NEW.id, NEW.prix);
    ELSIF NEW.prix IS DISTINCT FROM OLD.prix THEN
        INSERT INTO historique_plat (id_plat, prix) VALUES (NEW.id, NEW.prix);
    END IF;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_historiser_prix_plat
AFTER INSERT OR UPDATE OF prix ON plat
FOR EACH ROW
EXECUTE FUNCTION fn_historiser_prix_plat();