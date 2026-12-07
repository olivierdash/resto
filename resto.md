# Liste de tâches : MVP gestion de restaurant (ventes)

## 1. Cadrage
- [ ] Définir le périmètre : prise de commande + suivi des ventes uniquement (pas de stock, pas de compta) **(Fana + Olivier)**
- [ ] Définir les 2 rôles : **Employé** et **Manager** **(Fana + Olivier)**
- [ ] Lister les user stories : **(Fana + Olivier)**
  - Employé : choisir une table, ajouter des plats, valider la commande, encaisser
  - Manager : voir le chiffre d'affaires, les plats les plus vendus, les ventes par employé
- [ ] Choisir la stack technique **(Fana + Olivier)**

## 2. Conception de la base de données
- [x] Modéliser les tables : `utilisateur` (rôle), `categorie`, `plat`, `commande`, `ligne_commande`, `paiement` **(Fana + Olivier)**
- [ ] Prévoir les statuts de commande (cree, valide, annulée) **(Fana + Olivier)**
- [ ] Stocker le prix du plat dans `historique_plat` (pour garder l'historique si le prix change) **(Fana + Olivier)**
- [ ] Créer le script SQL de création des tables **(Fana)**
- [ ] Créer un jeu de données de test (plats, employés, commandes sur plusieurs jours) **(Olivier)**

## 3. Authentification et rôles
- [ ] Page de connexion **(Olivier)**
- [x] Gestion de session / token **(Fana)**
- [ ] Redirection selon le rôle (employé → prise de commande, manager → tableau de bord) **(Olivier)**
- [x] Protection des routes par rôle **(Fana)**

## 4. Back-end : module Commandes (Employé)
- [x] Lister les plats par catégorie **(Fana)**
- [x] Ajouter plat **(Fana)**
- [ ] Ajouter / modifier / supprimer une ligne de commande **(Fana)**
- [ ] Calculer le total de la commande **(Fana)**
- [ ] Changer le statut de la commande **(Fana)**
- [ ] Enregistrer le paiement (mode de paiement, montant) **(Fana)**
- [ ] Annuler une commande **(Fana)**

## 5. Back-end : module Résultats de ventes (Manager)
- [ ] Chiffre d'affaires par jour / semaine / mois **(Olivier)**
- [ ] Nombre de commandes sur une période **(Olivier)**
- [ ] Panier moyen **(Olivier)**
- [ ] Top des plats vendus **(Olivier)**
- [ ] Ventes par employé **(Olivier)**
- [ ] Ventes par catégorie **(Olivier)**
- [ ] Filtre par période (date début / date fin) **(Olivier)**
- [ ] Liste détaillée des commandes avec filtres **(Olivier)**

## 6. Front-end : Employé
- [ ] Écran de prise de commande (catalogue + panier de la commande) **(Fana)**
- [ ] Écran récapitulatif et validation **(Fana)**
- [ ] Écran d'encaissement **(Fana)**
- [ ] Liste des commandes en cours **(Fana)**

## 7. Front-end : Manager
- [ ] Tableau de bord avec indicateurs clés (CA, nb commandes, panier moyen) **(Olivier)**
- [ ] Graphique d'évolution des ventes **(Olivier)**
- [ ] Classement des plats / employés **(Olivier)**
- [ ] Sélecteur de période **(Olivier)**
- [ ] Tableau des commandes avec détail **(Olivier)**

## 8. Gestion du catalogue (minimum)
- [ ] CRUD des plats et catégories (accès manager) **(Olivier)**
- [ ] Activer / désactiver un plat (indisponible) **(Olivier)**

## 9. Tests et validation
- [ ] Tester le flux complet : connexion → commande → paiement → apparition dans le tableau de bord **(Fana + Olivier)**
- [ ] Vérifier la cohérence des totaux entre commandes et statistiques **(Fana + Olivier)**
- [ ] Tester les accès interdits (employé vers pages manager) **(Fana + Olivier)**
- [ ] Corriger les bugs bloquants **(Fana + Olivier)**

## 10. Livraison
- [ ] Préparer les données de démonstration **(Olivier)**
- [ ] Déployer l'application **(Fana)**
- [ ] Rédiger un court guide d'utilisation par rôle **(Olivier)**

**Ordre conseillé :** 1 → 2 → 3 → 4 → 6 → 5 → 7 → 8 → 9 → 10 (le flux de commande d'abord, car les résultats du manager en dépendent).