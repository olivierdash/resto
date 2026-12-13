# commande sauvegarde

```bash
cp database.db ~/sauvegardes-resto/database.$(date +%Y%m%d-%H%M).db
ls -l ~/sauvegardes-resto/
```

## Partie 0 — Corrections, prérequis et décisions bloquantes

### 0.1 Bugs existants — par ordre de priorité

- [ ] **`Database/011-admin.sql` — admin non fonctionnel (BLOQUANT)**
  - `idRole = 1` (employé) au lieu du rôle admin.
  - `UPDATE ... WHERE email = admin@example.com` non quotée → erreur SQL.
  - Hash placeholder invalide ; le mot de passe annoncé ne correspond pas.
  - Corriger la requête et fournir un hash de mot de passe valide.
  - **Critère d’acceptation :** après reconstruction depuis les scripts, un admin peut se connecter.

- [ ] **`Database/008-addPrixPlat.sql` — `duplicate column name: prix`**
  - Rendre le script idempotent ou vérifier l’existence de la colonne.
  - **Critère d’acceptation :** exécution sans erreur sur base vierge et base déjà migrée.

- [ ] **Ordre des scripts SQL / README de reconstruction**
  - Convention `001-*.sql`, `002-*.sql`, … et documentation de l’ordre.
  - **Critère d’acceptation :** reconstruction de zéro sans erreur.

- [ ] **Retirer `test1234` du README**
  - Remplacer par variable d’environnement ou placeholder.
  - **Critère d’acceptation :** aucun mot de passe en clair dans le dépôt.

- [ ] **`display_errors` désactivé hors développement**
  - **Critère d’acceptation :** `display_errors = Off` en production.

- [ ] **Middleware `/commandes` — autoriser `employe` + `manager`**
  - Le manager reçoit un 403 actuellement.
  - **Critère d’acceptation :** `employe` et `manager` accèdent à `/commandes` ; `client` reçoit toujours 403.

- [ ] **Nettoyage panier / validation commande**
  - `CartService::snapshot()` : ignorer les plats `desactiver = 1`.
  - `CommandeService::validate()` : revérifier la disponibilité avant validation.
  - **Critère d’acceptation :** un plat désactivé entre ajout et validation ne peut pas être commandé.

- [ ] **Clarifier `/inscription`**
  - Aujourd’hui `POST /inscription` crée un **client**, pas un utilisateur.
  - Décider : renommer ou créer un vrai endpoint `/inscription`.
  - **Critère d’acceptation :** README et comportement réel alignés.

- [ ] **Route `/plats/{id}`**
  - Documentée dans le README mais absente du code.
  - Décider : implémenter ou retirer du README.
  - **Critère d’acceptation :** cohérence README / routes réelles.

- [ ] **Rate limiting connexion — emails inconnus**
  - `enregistrerEchec()` n’est appelé qu’après `findByEmail()` réussi → aucun rate limit sur un email inexistant.
  - Enregistrer aussi les tentatives sur emails inconnus (sans stocker l’email en clair si nécessaire).
  - **Critère d’acceptation :** un email inexistant déclenche bien la limitation après N échecs.

### 0.2 Bugs transverses découverts par l’audit

- [ ] **Aucun CSRF dans tout le projet (BLOQUANT sécurité)**
  - Ajouter un jeton CSRF sur **tous** les formulaires (publics, admin, futurs).
  - Middleware de vérification sur tous les POST/PATCH/DELETE.
  - **Critère d’acceptation :** un POST sans jeton est refusé ; un POST avec jeton valide fonctionne. Ce point n’est pas seulement admin, il est transversal.

- [ ] **Créer `DECISIONS.md`** (ou section dédiée dans `README.md`)
  - Aucun fichier de décisions n’existe aujourd’hui.
  - **Critère d’acceptation :** les décisions listées en Partie E y sont consignées.

### 0.3 Modélisation / colonnes à ajouter

- [ ] **`clients` — ajouter `created_at` et `deleted_at`**
  - `created_at` indispensable pour `dateCreationMin/Max`.
  - `deleted_at` pour la suppression logique.
  - **Critère d’acceptation :** colonnes présentes et correctement remplies.

- [ ] **`plats` — convention `desactiver` (inversée)**
  - Utiliser `desactiver = 1` pour “Indisponible”, `desactiver = 0` pour “Disponible”.
  - Aucune migration vers `disponible` nécessaire.
  - **Critère d’acceptation :** aucune occurrence de `disponible = false/true` dans le code lié aux plats.

- [ ] **`plats` — `stock` / `seuil_stock` (ou acter l’absence)**
  - Soit on ajoute, soit on documente qu’aucun plat n’a de stock et on adapte C2.
  - **Critère d’acceptation :** décision prise, documentée, implémentée.

- [ ] **`utilisateurs` — `created_at` (manquant)**
  - Nécessaire pour l’affichage et le tri côté admin.
  - **Critère d’acceptation :** colonne présente, valeurs remplies.

- [ ] **`utilisateurs` — `email_verified_at`**
  - Dépend de B2. À créer avec B2, pas isolément.
  - **Critère d’acceptation :** colonne + filtre admin fonctionnels une fois B2 fait.

- [ ] **`utilisateurs` — `deleted_at` vs `actif` (à trancher)**
  - Aujourd’hui seul `actif` existe et fonctionne (auto-désactivation bloquée).
  - Recommandation : conserver `actif` pour “désactivé” et n’ajouter `deleted_at` que si la corbeille doit lister les utilisateurs.
  - **Critère d’acceptation :** décision documentée ; pas de doublon de logique.

- [ ] **Clarifier la notion de “client”**
  - `clients` = annuaire CRM, sans authentification.
  - Décider : ajouter un rôle `client` dans `roles`, ou retirer “client” des filtres et de la matrice des droits.
  - **Critère d’acceptation :** décision documentée et cohérente dans toute la TODO.

### 0.4 Tables à créer

- [ ] `password_resets` (B1)
- [ ] `email_verifications` ou colonnes sur `utilisateurs` (B2)
- [ ] `audit_logs` (B3)
- [ ] `commande_statut_historique` (B4)
- [ ] `user_preferences` (C3)
- [ ] `settings` (D6, si retenue)
- [ ] **(Éventuel) `idempotency_key` sur `commandes` / `paiements`** (C4)

**Critère global :** chaque table créée via un script `012-*.sql`, `013-*.sql`, … dans l’ordre, base reconstruite sans erreur.

### 0.5 Matrice des droits — état réel vs cible

Routes **existantes aujourd’hui** (toutes protégées par `ROLE_ADMIN`) :

| Route | admin | manager | employe | client |
|---|---|---|---|---|
| `GET /admin` | ✅ | ❌ 403 | ❌ 403 | ❌ 403 |
| `POST /admin/utilisateurs` | ✅ | ❌ 403 | ❌ 403 | ❌ 403 |
| `PATCH /admin/utilisateurs` | ✅ | ❌ 403 | ❌ 403 | ❌ 403 |
| `POST /admin/utilisateurs/toggle` | ✅ | ❌ 403 | ❌ 403 | ❌ 403 |
| `GET /commandes` | ✅ | ✅ (à corriger) | ✅ (à corriger) | ❌ 403 |

Routes **à créer** (à ne pas documenter comme existantes) : `/admin/journal`, `/admin/corbeille`, `/admin/configuration`, `/commandes/{id}`, `/admin/utilisateurs/{id}/editer`, `/admin/utilisateurs/{id}/role`, `/admin/utilisateurs/{id}/reset`.

**Critère d’acceptation :** matrice dans `README.md` distinguant clairement “existant” et “à créer”.

### 0.6 Décisions bloquantes à trancher avant code

- [ ] **Connexion admin : page dédiée ou login partagé ?**
  - Le login général redirige déjà correctement l’admin vers `/admin`. Recommandation : garder le login partagé, documenter.
- [ ] **Rôle `client`** : ajouter dans `roles` ou retirer des filtres/matrice ?
- [ ] **Désactivation utilisateur** : `actif` (existant) ou `deleted_at` ?
- [ ] **Configuration admin** retenue ou non ? Sinon, où sont fixées les valeurs (constantes PHP, fichier de config) ?
- [ ] **Durée du jeton de reset**, **hachage du jeton**, **envoi réel ou simulé**.
- [ ] **Règle de restauration des données liées** (corbeille).
- [ ] **Purge automatique de la corbeille** : oui/non + délai.
- [ ] **Critère de commande en retard**.
- [ ] **Seuil de stock bas** (fixe ou par produit).
- [ ] **Liste des actions à journaliser** avec justification.

---

## Partie A — Catalogue, clients, commandes et affichage

### A1. Désactivation / suppression logique

- [ ] **Plat — action explicite “Supprimer” (soft delete)**
  - `desactiver = 1`. Aucun `DELETE` SQL.
  - Confirmation obligatoire.
  - Reste visible côté gestionnaire avec statut “Indisponible”.
  - Disparaît du menu client.
  - Commandes existantes intactes.
  - **Critère d’acceptation :** `desactiver = 1`, plat absent du menu client, présent côté gestionnaire, aucune commande modifiée.

- [ ] **Client — suppression logique via `deleted_at`**
  - `deleted_at` nullable sur `clients` + `created_at`.
  - Action “Supprimer” renseigne `deleted_at`. Aucun `DELETE` SQL.
  - `client_id` conservé dans commandes/paiements (pas de `NULL`, pas de `ON DELETE SET NULL`).
  - Exclus par défaut des listes, filtres, sélecteurs.
  - Badge visuel pour les clients supprimés.
  - “Client supprimé” dans commandes/paiements.
  - **Critère d’acceptation :** suppression sans casse des commandes/paiements, exclusion par défaut.

### A2. Filtres

- [ ] **Catalogue gestionnaire — filtres plats**
  - `prixMin` / `prixMax` (validation `<=` et positifs).
  - Filtre `disponible` (Tous / Disponible / Indisponible) mappé sur `desactiver`.
  - Filtres `AND`, URL, reset, pagination cohérente.

- [ ] **Clients — filtres**
  - `dateCreationMin` / `dateCreationMax` via `created_at` (dates inclusives).
  - Validation `<=`.
  - Exclure les supprimés par défaut.
  - Filtre “Inclure les supprimés”, badge visuel.
  - Reset, URL.

### A3. Pagination et basculement Liste / Grille

- [ ] **Catalogue gestionnaire**
  - Pagination serveur 12/page.
  - Grille Tailwind : 1 col mobile, 2 tablette, 3–4 desktop.
  - Basculement Liste/Grille sans changer page, taille ni filtres.
  - Contrôles : précédent, suivant, numéro de page, total.
  - Aucun doublon / élément manquant.

- [ ] **Menu gestionnaire**
  - Même comportement.

### A4. Page détail commande

- [ ] Créer `GET /commandes/{id}` + contrôleur + vue `DetailCommande`.
- [ ] Ajouter `c.id` dans `StatistiqueModel::getCommandesDetaillees()` pour le lien depuis la liste.
- [ ] Afficher : n° commande, date, statut, client ou “Client supprimé”, lignes (plat, quantité, PU, sous-total), total, paiement(s) + mode.
- [ ] Commande introuvable : 404 ou message dédié.
- **Critère d’acceptation :** page accessible, données exactes, cas client supprimé OK.

### A5. Libellés

- [ ] Plats : “Disponible / Indisponible” côté UI (ne pas toucher aux “Actif/Désactivé” des utilisateurs, notion différente).
- **Critère d’acceptation :** aucune occurrence “Actif/Désactivé” pour les plats.

---

## Partie B — Sécurité et comptes

### B1. Mot de passe oublié

- [ ] Page publique de demande.
- [ ] Champ email + validation.
- [ ] Table `password_resets`.
- [ ] Jeton aléatoire sûr, haché (à documenter).
- [ ] Durée de validité (ex. 30 min, à documenter).
- [ ] Lien de réinitialisation généré, envoi réel ou simulé.
- [ ] Page de saisie du nouveau mot de passe, complexité serveur.
- [ ] Jeton à usage unique.
- [ ] Message identique compte existant ou non.
- [ ] Limite par email/IP, blocage temporaire.

### B2. Vérification de l’adresse e-mail

- [ ] `email_verified_at` sur utilisateurs.
- [ ] Jeton à l’inscription, envoi réel ou simulé.
- [ ] Renvoi possible, avec limitation.
- [ ] Fonctionnalités bloquées tant que non vérifié, message clair.
- [ ] Changement d’email : nouvelle adresse vérifiée avant remplacement, ancienne conservée jusqu’à confirmation.
- [ ] Règle d’accès avant vérification documentée.

### B3. Journal des actions sensibles

- [ ] Table `audit_logs` (action, utilisateur, date, cible, détails non sensibles, IP).
- [ ] Journaliser connexions échouées (y compris emails inconnus, voir 0.1).
- [ ] Journaliser connexions réussies (recommandé).
- [ ] Journaliser suppressions logiques et définitives.
- [ ] Journaliser changements de rôle (ancien → nouveau).
- [ ] Journaliser resets de mot de passe et changements d’email.
- [ ] Journaliser création/modification/désactivation d’un utilisateur (admin).
- [ ] Écran `/admin/journal`, protégé `role:admin`, 403 non-admin.
- [ ] Pagination serveur, filtres action/utilisateur/date (AND).
- [ ] Aucun mot de passe, jeton ou secret dans les logs.
- [ ] Tableau “Actions journalisées + justification” rempli.

### B4. Historique des changements de statut

- [ ] Table `commande_statut_historique` (commande, ancien, nouveau, utilisateur, date).
- [ ] Enregistrement automatique à chaque changement.
- [ ] Affichage chronologique dans `DetailCommande`.
- [ ] Matrice de transitions définie côté serveur.
- [ ] Transitions non autorisées refusées et **non enregistrées**.

**Matrice minimale :**

| Départ | Suivants | Rôle |
|---|---|---|
| `cree` | `validee` | employé / manager (après paiement) |
| `cree` | `annulee` | à définir |
| `validee` | * | interdit |
| `annulee` | * | interdit |

### B5. Tests de sécurité

- [ ] Jeton expiré refusé.
- [ ] Jeton déjà utilisé refusé.
- [ ] Email inconnu → même message.
- [ ] Demandes rapprochées limitées (y compris email inconnu).
- [ ] `/admin/journal` 403 pour non-admin.
- [ ] Transition non autorisée refusée.
- [ ] CSRF absent → requête refusée.
- [ ] Résultats documentés.

---

## Partie C — Corbeille, tableau de bord, préférences, résilience

### C1. Corbeille et restauration

- [ ] Écran corbeille listant les éléments `deleted_at` non nul.
- [ ] Types concernés à définir (clients, plats, utilisateurs si `deleted_at` retenu, commandes).
- [ ] Action “Restaurer” → `deleted_at = NULL`.
- [ ] Suppression définitive réservée admin, avec confirmation.
- [ ] Journaliser restauration + suppression définitive.
- [ ] Règle des données liées documentée.
- [ ] Purge automatique : décision + documentation.

### C2. Alertes du tableau de bord

- [ ] `stock` / `seuil_stock` sur plats (ou acter l’absence et adapter).
- [ ] Calcul produits sous seuil.
- [ ] Critère de commande en retard défini.
- [ ] Calcul des retards.
- [ ] Alertes avec texte + icône (pas couleur seule).
- [ ] Liens vers listes filtrées.
- [ ] Calculs SQL, requête stock bas collée dans README.

### C3. Préférences utilisateur

- [ ] Table `user_preferences`.
- [ ] Choix langue (≥ 2 langues).
- [ ] Organisation traductions documentée.
- [ ] Activation / désactivation notifications.
- [ ] Persistance serveur (pas seulement `localStorage`).
- [ ] Préférences liées au compte, retrouvées après reconnexion depuis autre navigateur.

### C4. Perte de connexion

- [ ] Message clair en cas d’échec réseau.
- [ ] Saisie conservée après échec.
- [ ] Bouton “Réessayer”.
- [ ] Détection `navigator.onLine` + événements `online`/`offline`.
- [ ] Anti-doublon (idempotence / vérif serveur / désactivation du bouton).
- [ ] Méthode de test documentée.
- [ ] Explication en 3 lignes doublon + prévention.

### C5. Contrôle qualité final

- [ ] Aucun secret dans Git (retirer `test1234`, vérifier clés).
- [ ] Droits vérifiés sur toutes les routes (existantes et nouvelles).
- [ ] Recréation SQLite de zéro à partir des scripts, sans erreur.
- [ ] Parcours principaux relus mobile + desktop.
- [ ] Liste des fonctions non terminées dans le README.
- [ ] (Optionnel) Tests automatisés sur parcours critiques.

---

## Partie D — Interface Administrateur (état réel + cible)

### D1. Layout / routes / middleware

**État réel :**
- ✅ Routes `/admin/*` protégées par `RoleMiddleware(ROLE_ADMIN)`.
- ✅ Redirection vers `/connexion` pour anonyme, 403 pour rôle insuffisant.
- ✅ Login général redirige déjà l’admin vers `/admin`.
- ❌ Pas de layout admin dédié (hérite de `base.twig` public).
- ❌ Pas de sidebar / header admin.

**À faire :**
- [ ] **Conserver le login partagé** (pas de `/admin/connexion`).
- [ ] **Layout admin dédié** (`admin/layout.twig`) avec sidebar : Tableau de bord, Utilisateurs, Journal, Corbeille, Configuration, Déconnexion.
- [ ] **Sidebar responsive Tailwind** (repliable mobile).
- [ ] Header admin (nom de l’admin, lien de déconnexion).
- [ ] **Documenter la décision** “login partagé” dans `DECISIONS.md`.
- **Critère d’acceptation :** layout cohérent sur mobile/tablette/desktop, décision documentée.

### D2. Tableau de bord administrateur

**État réel :** `/admin` est aujourd’hui une page de gestion utilisateurs, pas un dashboard.

**À faire :**
- [ ] **Séparer gestion utilisateurs → `/admin/utilisateurs`**.
- [ ] **Créer `/admin` comme vrai dashboard** avec cartes :
  - utilisateurs par rôle (SQL),
  - commandes du jour / semaine (SQL),
  - alertes actives (C2),
  - dernières entrées journal (5–10, dépend de B3),
  - raccourcis.
- [ ] Chaque carte cliquable → liste filtrée correspondante.
- **Critère d’acceptation :** chiffres SQL exacts, cartes cliquables, dépendances B3/C2 signalées comme prérequis.

### D3. Gestion des utilisateurs (à déplacer sous `/admin/utilisateurs`)

**État réel :** création + activer/désactiver seulement. Ni édition, ni rôle modifiable, ni pagination, ni filtres, ni reset, ni soft delete.

**À faire, par ordre :**

- [ ] **Déplacer l’écran existant sous `/admin/utilisateurs`** (prérequis D2).
- [ ] **Pagination serveur 12/page** (remplacer `allAvecRole()`).
- [ ] **Colonnes réelles** : `id, nom, prénom, email, rôle, actif, created_at, actions`.
  - `email_verified_at` à afficher **seulement après B2**.
  - `created_at` à ajouter en 0.3.
- [ ] **Filtres** : rôle, statut vérification (après B2), recherche nom/email — AND, URL, reset.
  - **Supprimer l’option “client”** tant que le rôle `client` n’existe pas dans `roles`.
- [ ] **Créer un utilisateur** (existe) : ajouter règles de complexité mot de passe.
- [ ] **Modifier un utilisateur** (nom, email, rôle) — route à créer.
- [ ] **Changer le rôle** — journalisation ancien → nouveau (B3).
- [ ] **Garde-fou “dernier admin”** — interdire l’auto-retrait du rôle admin et la désactivation du dernier admin.
- [ ] **Désactiver / réactiver** (existe) : conserver `actif`, **décision à documenter**.
- [ ] **Suppression logique** : à ne faire que si `deleted_at` retenu ; sinon documenter que `actif` fait office.
- [ ] **Reset mot de passe par admin** : déclencher le lien B1, ne jamais voir/saisir le mot de passe.
- **Critère d’acceptation :** chaque action journalisée dans `audit_logs`, `client` retiré des filtres tant que non existant.

### D4. Journal d’audit — `/admin/journal`

**État réel :** inexistant. Aucune table `audit_logs`.

**À faire :** implémenter **B3** avant, puis intégrer l’écran au layout admin (sidebar).

### D5. Corbeille — `/admin/corbeille`

**État réel :** inexistant. Pas de `deleted_at` sur les entités concernées.

**À faire :** implémenter **C1** avant, puis intégrer au layout admin. **Prérequis :** trancher `utilisateurs.deleted_at` vs `actif` (0.3).

### D6. Configuration — `/admin/configuration` (facultatif)

**État réel :** inexistant. Aucune table `settings`.

**À faire :**
- [ ] **Décider si retenue**.
- [ ] Si oui : table `settings`, écran, valeurs (seuil stock, délai retard, durée jeton, purge corbeille).
- [ ] Si non : documenter explicitement où sont fixées ces valeurs (constantes PHP, fichier de config).
- **Critère d’acceptation :** décision tracée ; si retenue, modifications persistées et prises en compte par C1/C2/B1.

### D7. Sécurité de l’interface admin

**État réel :** aucun CSRF (transversal, voir 0.2), rate limiting générique contournable sur emails inconnus, aucune journalisation admin.

**À faire :**
- [ ] **CSRF** : traité en **0.2** (transversal, pas seulement admin).
- [ ] **Rate limiting connexion admin** : dépend de 0.1 (emails inconnus).
- [ ] **Journaliser toutes les actions admin sensibles** : dépend de B3.
- [ ] **Déconnexion** : déjà OK.
- [ ] **Aucune donnée sensible dans l’URL** : revérifier après B1/B2.
- **Critère d’acceptation :** chaque exigence renvoie à sa dépendance réelle.

### D8. Tests de l’interface admin

**Prérequis bloquant :** corriger `011-admin.sql` et vérifier qu’un admin peut se connecter après reconstruction (**0.1**).

- [ ] Anonyme → `/admin` redirige `/connexion` (existant, à documenter).
- [ ] `employe` / `manager` → 403 (existant, à documenter).
- [ ] `client` → 403 **si** le rôle `client` existe.
- [ ] Admin → accès complet.
- [ ] Création / modification / changement de rôle / désactivation → `audit_logs` (dépend B3).
- [ ] Dernier admin protégé (auto-retrait rôle + auto-désactivation).
- [ ] Corbeille : restauration + suppression définitive journalisées (dépend C1).
- [ ] Configuration persistée (si D6 retenue).
- **Critère d’acceptation :** chaque test est documenté avec son statut et ses dépendances.

---

## Partie E — Décisions à documenter (`DECISIONS.md` ou `README.md`)

Créer le fichier s’il n’existe pas. Y consigner :

- [ ] Convention `desactiver` inversé sur `plats`.
- [ ] Notion de “client” (annuaire CRM ou rôle authentifié ?).
- [ ] Login admin partagé (pas de `/admin/connexion`).
- [ ] Désactivation utilisateur : `actif` (retenu) vs `deleted_at`.
- [ ] Rôle `client` : ajouté dans `roles` ou retiré des filtres/matrice.
- [ ] Configuration admin : retenue ou fixée en constantes.
- [ ] Durée du jeton de reset, hachage, envoi réel ou simulé.
- [ ] Règle de restauration des données liées.
- [ ] Purge automatique de la corbeille (oui/non, délai).
- [ ] Critère de commande en retard.
- [ ] Seuil de stock bas (fixe ou par produit).
- [ ] Matrice des droits `admin / manager / employe / client` — distincte “existant” vs “à créer”.
- [ ] Liste des actions journalisées avec justification.
- [ ] Matrice de transitions de statut des commandes.
- [ ] Ordre et convention des scripts SQL.
- [ ] Règle du dernier admin (auto-retrait rôle interdit).