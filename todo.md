# commande sauvegarde

```bash
cp database.db ~/sauvegardes-resto/database.$(date +%Y%m%d-%H%M).db
ls -l ~/sauvegardes-resto/
```
# TODO finale (intégrant les corrections du projet réel)

## Partie 0 — Corrections de bugs et prérequis techniques

### 0.1 Bugs existants à corriger

- [ ] **Middleware `/commandes` : autoriser employé + manager**
  - Aujourd’hui le manager reçoit un 403.
  - Autoriser les rôles `employe` et `manager` sur la liste et le détail des commandes.
  - **Critère d’acceptation :** un manager et un employé accèdent à `/commandes` ; un client reçoit toujours 403.

- [ ] **`Database/008-addPrixPlat.sql` — erreur `duplicate column name: prix`**
  - Corriger le script pour qu’il soit idempotent ou vérifie l’existence de la colonne.
  - **Critère d’acceptation :** le script s’exécute sans erreur sur une base vierge et sur une base déjà migrée.

- [ ] **`Database/011-admin.sql` — admin mal créé**
  - `admin@example.com` non quoté.
  - Admin créé avec le rôle 1 au lieu du rôle `admin`.
  - Corriger la requête.
  - **Critère d’acceptation :** le script crée un compte admin avec l’e-mail et le rôle corrects.

- [ ] **Ordre des scripts SQL / README de reconstruction**
  - Définir une convention claire : `001-*.sql`, `002-*.sql`, … `012-*.sql`, etc.
  - Corriger le README de reconstruction pour refléter l’ordre réel.
  - **Critère d’acceptation :** reconstruire la base de zéro à partir des scripts dans l’ordre documenté ne produit aucune erreur.

- [ ] **Retirer `test1234` du README**
  - Remplacer par une variable d’environnement ou un placeholder documenté.
  - **Critère d’acceptation :** aucune occurrence de mot de passe en clair dans le dépôt.

- [ ] **Désactiver `display_errors` hors développement**
  - Configurer la valeur par environnement.
  - **Critère d’acceptation :** en production, `display_errors = Off`.

- [ ] **Nettoyer les plats désactivés dans le panier**
  - Dans `CartService::snapshot()` : ignorer les plats `desactiver = 1`.
  - Dans `CommandeService::validate()` : revérifier la disponibilité de chaque plat au moment de la validation.
  - **Critère d’acceptation :** un plat désactivé entre l’ajout au panier et la validation ne peut pas être commandé.

- [ ] **Clarifier `/inscription`**
  - Aujourd’hui `POST /inscription` crée un **client**, pas un utilisateur.
  - Décider et documenter : soit `/inscription` crée un utilisateur, soit elle est renommée `/clients/inscription` et un vrai endpoint `/inscription` (utilisateur) est créé.
  - **Critère d’acceptation :** le comportement correspond au nom de la route et au README.

- [ ] **Route `/plats/{id}`**
  - Documentée dans le README mais absente du code.
  - Décider : implémenter la route ou retirer la mention du README.
  - **Critère d’acceptation :** README et routes réels sont cohérents.

### 0.2 Modélisation / colonnes à ajouter

- [ ] **`clients` — ajouter `created_at` et `deleted_at`**
  - Sans `created_at`, le filtre `dateCreationMin/Max` est impossible.
  - `deleted_at` est nécessaire pour la suppression logique.
  - **Critère d’acceptation :** les deux colonnes existent et sont remplies correctement.

- [ ] **`plats` — convention de désactivation**
  - La colonne réelle est `desactiver` (inversée par rapport à `disponible`).
  - Dans le code et les requêtes : utiliser `desactiver = 1` pour “Indisponible”, `desactiver = 0` pour “Disponible”.
  - Aucune migration vers `disponible` nécessaire, mais documenter la convention.
  - **Critère d’acceptation :** aucune occurrence de `disponible = false` ou `disponible = true` dans le code lié aux plats.

- [ ] **`plats` — ajouter `stock` et `seuil_stock` (ou acter l’absence)**
  - Soit on ajoute ces colonnes pour l’alerte de stock bas.
  - Soit on documente qu’aucun plat n’a de stock et on adapte l’alerte C2.
  - **Critère d’acceptation :** la décision est prise, documentée et implémentée.

- [ ] **`utilisateurs` — ajouter `email_verified_at`**
  - Champ nullable.
  - **Critère d’acceptation :** la base distingue un compte vérifié d’un compte non vérifié.

- [ ] **Clarifier la notion de “client”**
  - Aujourd’hui `clients` est un annuaire CRM sans authentification.
  - Décider : le “menu client” est-il public ? Existe-t-il un rôle `client` distinct des utilisateurs ?
  - Documenter la réponse.
  - **Critère d’acceptation :** le README décrit clairement qui est “le client” et comment il accède au menu.

### 0.3 Tables à créer

- [ ] **`password_resets`** (email/user_id, token, expiration, utilisé)
- [ ] **`email_verifications`** (ou colonnes sur utilisateurs)
- [ ] **`audit_logs`** (action, utilisateur, date, cible, détails non sensibles, IP éventuelle)
- [ ] **`commande_statut_historique`** (commande, ancien statut, nouveau statut, utilisateur, date)
- [ ] **`user_preferences`** (utilisateur, langue, notifications activées)
- [ ] **(Éventuel) `idempotency_key` sur `commandes` ou `paiements`** pour la protection anti-doublon.

**Critère global :** chaque table est créée par un script `012-*.sql`, `013-*.sql`, … dans l’ordre, et la base se reconstruit sans erreur.

### 0.4 Matrice des droits

- [ ] **Définir et documenter la matrice `admin / manager / employe / client`**
  - Pour chaque route et action du projet :
    - qui peut accéder,
    - qui peut modifier,
    - qui reçoit 403.
  - **Critère d’acceptation :** la matrice existe dans le README et chaque route applique le contrôle correspondant.

### 0.5 Décisions à trancher et à documenter

- [ ] **Liste des actions à journaliser** (connexion, déconnexion, reset, changement de rôle, suppression, restauration, changement de statut…)
- [ ] **Durée de validité du jeton de reset**
- [ ] **Jeton stocké en clair ou haché**
- [ ] **Envoi réel ou simulé des e-mails**
- [ ] **Règle de restauration des données liées**
- [ ] **Purge automatique de la corbeille ou non**
- [ ] **Critère de “commande en retard”**
- [ ] **Seuil de stock bas (fixe ou par produit)**

**Critère global :** chaque décision est écrite dans le README ou un fichier `DECISIONS.md`.

---

## Partie A — Catalogue, clients, commandes et affichage

### A1. Désactivation / suppression logique

- [ ] **Plat — action explicite “Supprimer” (soft delete)**
  - La colonne réelle est `desactiver` (inversée).
  - L’action met `desactiver = 1`. Aucun `DELETE` SQL.
  - Confirmation obligatoire avant action.
  - Le plat reste visible côté gestionnaire avec le statut “Indisponible”.
  - Le plat disparaît du menu client.
  - Les commandes existantes restent intactes.
  - **Critère d’acceptation :** après action, `desactiver = 1`, le plat disparaît du menu client, reste consultable côté gestionnaire, et aucune commande existante n’est modifiée.

- [ ] **Client — suppression logique via `deleted_at`**
  - `deleted_at` nullable sur `clients` (et `created_at` ajouté en Partie 0).
  - L’action “Supprimer” renseigne `deleted_at`.
  - Aucun `DELETE` SQL.
  - Les commandes et paiements conservent `client_id` : pas de `NULL`, pas de `ON DELETE SET NULL`.
  - Par défaut, les clients supprimés sont exclus des listes, filtres et sélecteurs.
  - Badge visuel pour les clients supprimés.
  - Affichage **“Client supprimé”** dans commandes/paiements.
  - **Critère d’acceptation :** supprimer un client ne casse aucune commande/paiement et n’apparaît plus par défaut dans les listes.

### A2. Filtres

- [ ] **Catalogue gestionnaire — filtres plats**
  - `prixMin` et `prixMax`.
  - Filtre `disponible` : Tous / Disponible / Indisponible (mappé sur `desactiver`).
  - Validation `prixMin <= prixMax` et valeurs positives.
  - Filtres combinés en `AND`.
  - Bouton “Réinitialiser les filtres”.
  - Filtres conservés dans l’URL.
  - Pagination tenant compte des filtres.

- [ ] **Clients — filtres**
  - `dateCreationMin` et `dateCreationMax` (dates inclusives, via `created_at`).
  - Validation `dateCreationMin <= dateCreationMax`.
  - Exclure les supprimés par défaut.
  - Filtre **“Inclure les supprimés”**.
  - Badge visuel sur les clients supprimés.
  - Bouton “Réinitialiser”.
  - Filtres conservés dans l’URL.

### A3. Pagination et basculement Liste / Grille

- [ ] **Catalogue gestionnaire**
  - Pagination serveur **12 éléments/page**.
  - Grille Tailwind responsive : 1 colonne mobile, 2 tablette, 3–4 desktop.
  - Basculement Liste / Grille sans changer page, taille ni filtres.
  - Contrôles : précédent, suivant, numéro de page, total.
  - Aucun doublon / élément manquant.

- [ ] **Menu gestionnaire**
  - Même comportement.

### A4. Page détail commande

- [ ] **Créer la route `GET /commandes/{id}`**
- [ ] **Créer le contrôleur + la vue `DetailCommande`**
- [ ] **Ajouter `c.id` dans `StatistiqueModel::getCommandesDetaillees()`** pour construire le lien depuis la liste.
- [ ] **Contenu affiché**
  - N° commande, date, statut.
  - Client ou **“Client supprimé”** si `deleted_at IS NOT NULL`.
  - Lignes : plat, quantité, prix unitaire, sous-total.
  - Total.
  - Paiement(s) et mode de paiement.
- [ ] **Commande introuvable :** 404 ou message dédié.
- **Critère d’acceptation :** la page est accessible depuis la liste, les données sont exactes, le cas “client supprimé” fonctionne.

### A5. Libellés

- [ ] **Remplacer “Actif / Désactivé / Activer / Désactiver” par “Disponible / Indisponible” côté plats uniquement**
  - Vérifier écrans, filtres, tableaux, messages, boutons.
  - **Ne pas toucher** aux “Actif/Désactivé” des utilisateurs (notion différente).
  - **Critère d’acceptation :** aucune occurrence de “Actif/Désactivé” pour les plats dans l’UI.

---

## Partie B — Sécurité et comptes

### B1. Mot de passe oublié

- [ ] Page publique de demande de réinitialisation.
- [ ] Champ email + validation client/serveur.
- [ ] Table `password_resets` (email/user_id, token, expiration, utilisé).
- [ ] Jeton aléatoire cryptographiquement sûr.
- [ ] Jeton stocké haché (à documenter).
- [ ] Durée de validité (ex. 30 min) à documenter.
- [ ] Lien de réinitialisation généré.
- [ ] Envoi réel ou simulé (fichier de log) à documenter.
- [ ] Page de saisie du nouveau mot de passe.
- [ ] Champs mot de passe + confirmation, complexité côté serveur.
- [ ] Jeton à usage unique.
- [ ] Message identique si le compte existe ou non.
- [ ] Limite de demandes par email / IP.
- [ ] Blocage temporaire des demandes excessives.

**Décisions à documenter :** durée du jeton, stockage haché, envoi réel ou simulé.

### B2. Vérification de l’adresse e-mail

- [ ] Colonne `email_verified_at` sur utilisateurs.
- [ ] Jeton de vérification généré à l’inscription.
- [ ] Lien envoyé (réel ou simulé).
- [ ] Action “Renvoyer le lien de vérification”, avec limitation.
- [ ] Fonctionnalités bloquées tant que l’email n’est pas vérifié, avec message clair.
- [ ] Changement d’email : vérification de la nouvelle adresse avant remplacement.
- [ ] Adresse en attente stockée, ancienne conservée jusqu’à confirmation.
- [ ] Documenter la règle d’accès avant vérification.

### B3. Journal des actions sensibles

- [ ] Table `audit_logs` : action, utilisateur, date, cible, détails non sensibles, IP éventuelle.
- [ ] Journaliser les connexions échouées.
- [ ] Journaliser les connexions réussies (optionnel mais recommandé).
- [ ] Journaliser les suppressions logiques et définitives.
- [ ] Journaliser les changements de rôle (ancien → nouveau).
- [ ] Journaliser les resets de mot de passe et changements d’email.
- [ ] Écran `/admin/journal`.
- [ ] Route protégée par rôle `admin`, 403 pour non-admins.
- [ ] Pagination serveur.
- [ ] Filtres par action, utilisateur, date (AND).
- [ ] Ne jamais écrire mots de passe, jetons ou secrets.
- [ ] Tableau **“Actions journalisées et justification”** rempli.

### B4. Historique des changements de statut

- [ ] Table `commande_statut_historique` (commande, ancien statut, nouveau statut, utilisateur, date).
- [ ] Enregistrement automatique à chaque changement.
- [ ] Affichage chronologique dans `DetailCommande`.
- [ ] Matrice de transitions autorisées définie côté serveur.
- [ ] Toute transition non autorisée est refusée et **non enregistrée**.

**Matrice minimale à définir :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| `cree` | `validee` | employé / manager (après paiement) |
| `cree` | `annulee` | à définir |
| `validee` | * | interdit |
| `annulee` | * | interdit |

### B5. Tests de sécurité

- [ ] Jeton expiré refusé.
- [ ] Jeton déjà utilisé refusé.
- [ ] Email inconnu → même message qu’email connu.
- [ ] Demandes rapprochées limitées.
- [ ] `/admin/journal` refusé en 403 pour non-admin.
- [ ] Transition de statut non autorisée refusée.
- [ ] Résultats documentés dans le TODO.

---

## Partie C — Corbeille, tableau de bord, préférences, résilience et qualité

### C1. Corbeille et restauration

- [ ] Écran corbeille listant les éléments avec `deleted_at`.
- [ ] Types concernés à définir (clients, plats, commandes).
- [ ] Action “Restaurer” : remet `deleted_at` à `NULL`.
- [ ] Mise à jour de la liste après restauration.
- [ ] Suppression définitive réservée à l’admin, avec confirmation.
- [ ] Restauration et suppression définitive journalisées.
- [ ] Règle de restauration des données liées définie et documentée.
- [ ] Décider s’il y a une purge automatique après délai et documenter.

### C2. Alertes du tableau de bord

- [ ] Ajouter `stock` / `seuil_stock` sur plats (ou adapter l’alerte si aucun stock).
- [ ] Calcul des produits sous le seuil.
- [ ] Critère de “commande en retard” défini.
- [ ] Calcul des commandes en retard.
- [ ] Alertes avec texte + icône (pas seulement couleur).
- [ ] Lien de chaque alerte vers la liste filtrée correspondante.
- [ ] Calculs réalisés en SQL.
- [ ] Seuil et critère de retard documentés.
- [ ] Requête SQL de stock bas collée dans le README.

### C3. Préférences utilisateur

- [ ] Table `user_preferences`.
- [ ] Choix de langue (au moins 2 langues).
- [ ] Organisation des traductions (fichiers de langue, tableau, etc.), documentée.
- [ ] Activation / désactivation des notifications.
- [ ] Enregistrement côté serveur (pas seulement `localStorage`).
- [ ] Préférences liées au compte.
- [ ] Préférences retrouvées après reconnexion depuis un autre navigateur.

### C4. Perte de connexion

- [ ] Message clair en cas d’échec réseau.
- [ ] Saisie du formulaire conservée après échec.
- [ ] Bouton “Réessayer”.
- [ ] Détection `navigator.onLine` + événements `online` / `offline`.
- [ ] Protection anti-doublon :
  - clé d’idempotence, ou
  - vérification serveur, ou
  - désactivation du bouton pendant l’envoi.
- [ ] Méthode de test documentée et résultat noté.
- [ ] Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l’éviter.

### C5. Contrôle qualité final

- [ ] Aucun secret dans Git : retirer `test1234` du README, vérifier les clés.
- [ ] Droits vérifiés sur toutes les routes, y compris nouvelles (corbeille, journal, préférences, détail commande).
- [ ] Recréation SQLite de zéro à partir des scripts, sans erreur.
- [ ] Parcours principaux relus sur mobile et desktop.
- [ ] Liste des fonctions non terminées rédigée dans le README.
- [ ] (Optionnel) Tests automatisés sur les parcours critiques.

---

## Partie D — Décisions à documenter

À rédiger dans `README.md` ou `DECISIONS.md` :

- [ ] Convention de désactivation des plats (`desactiver` inversé).
- [ ] Notion de “client” (annuaire CRM ou rôle authentifié ?).
- [ ] Durée du jeton de reset et raison.
- [ ] Jeton haché ou en clair.
- [ ] Envoi e-mail réel ou simulé.
- [ ] Règle de restauration des données liées.
- [ ] Purge automatique de la corbeille ou non.
- [ ] Critère de commande en retard.
- [ ] Seuil de stock bas (fixe ou par produit).
- [ ] Matrice des droits `admin / manager / employe / client`.
- [ ] Liste des actions journalisées avec justification.
- [ ] Matrice de transitions de statut des commandes.
- [ ] Ordre des scripts SQL et convention de nommage.