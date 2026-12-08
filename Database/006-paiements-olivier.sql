INSERT INTO paiements (idCommande, idModePaiement, datePaiement, montant)
SELECT c.id,
       (c.id % 3) + 1,
       c.dateCommande,
       SUM(lc.quantite * hp.prix)
FROM commandes c
JOIN ligne_commandes lc ON lc.idCommande = c.id
JOIN historique_plat hp ON hp.id = lc.idHistorique_plat
WHERE c.numeroCommande LIKE 'TEST-%'
  AND c.id NOT IN (SELECT idCommande FROM paiements)
GROUP BY c.id;