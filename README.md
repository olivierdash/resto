# Resto — Gargote (suivi commandes / caisse)

Application web PHP (FlightPHP + Twig + SQLite) pour gérer le catalogue de plats, les commandes, l'encaissement et un espace admin.

## Prérequis

- PHP 8.5+ (recommandé )
- Extensions PHP : `pdo_sqlite`, `sqlite3`, `mbstring`
- Composer
- SQLite3 (optionnel, pour inspecter la base)

Vérification rapide :

```bash
php -v
php -m | grep -E 'pdo_sqlite|sqlite3|mbstring'
composer -V
```

## Installation

Depuis la racine du projet :

```bash
composer install
```

## Base de données

Le projet utilise un fichier SQLite : `database.db` (à la racine).

### Option A — utiliser la base déjà fournie
Le dépôt contient déjà `database.db`. Vous pouvez lancer l'application directement.

### Option B — recréer la base depuis les scripts SQL
Les scripts sont dans `Database/` (schéma + données + migrations). Exemple de reconstruction :

```bash
rm -f database.db
sqlite3 database.db < Database/database.sql
sqlite3 database.db < Database/002-platTrg.sql
sqlite3 database.db < Database/003-views.sql
sqlite3 database.db < Database/004-client.sql
sqlite3 database.db < Database/007-users.sql
sqlite3 database.db < Database/data.sql
sqlite3 database.db < Database/005-commandes-olivier.sql
sqlite3 database.db < Database/006-paiements-olivier.sql
sqlite3 database.db < Database/008-addPrixPlat.sql
sqlite3 database.db < Database/009-addMdpToClient.sql
sqlite3 database.db < Database/010-clientWithoutMdp.sql
sqlite3 database.db < Database/011-admin.sql
```

> Remarque : la base fournie (`database.db`) est la référence la plus simple pour lancer le projet.

## Lancer le projet

Lancer le serveur PHP intégré en pointant sur `public/` :

```bash
php -S localhost:8000 -t public
```

Puis ouvrir : http://localhost:8000

## Comptes de démonstration

Comptes présents dans la base de démo :

| Rôle | Email | Mot de passe |
|---|---|---|
| Manager | `manager@resto.test` | *(voir avec l'équipe / base de démo)* |
| Employé | `aina@resto.test` | *(voir avec l'équipe / base de démo)* |
| Employé | `hery@resto.test` | *(voir avec l'équipe / base de démo)* |
| Admin | `admin@example.com` | *(voir avec l'équipe / base de démo)* |

> Les mots de passe sont stockés hashés (`password_hash`). Si besoin, créer un nouvel utilisateur admin/manager via la base ou l'espace admin.
### REMARQUE : les mots de chaque utilisateur est : test1234

### Créer/promouvoir un admin (SQLite)

```bash
sqlite3 database.db "UPDATE utilisateurs SET idRole = (SELECT id FROM roles WHERE libelle='admin') WHERE email='admin@example.com';"
```

## Espaces / routes principales

- `/connexion` : connexion
- `/` : menu / accueil (selon rôle)
- `/commande` : panier / enregistrement commande
- `/caisse` : encaissement
- `/commandes` : liste des commandes (staff)
- `/clients` : gestion clients (recherche, tri, pagination)
- `/manager/dashboard` : tableau de bord manager
- `/manager/catalogue` : gestion catalogue (manager)
- `/plats/{id}` : détail d'un plat (modification côté manager)
- `/admin` : espace administrateur (création utilisateur, désactivation/réactivation)

## Structure du projet

- `public/index.php` : point d'entrée / routes FlightPHP
- `app/Controllers/` : contrôleurs
- `app/Models/` : accès base de données
- `app/views/` : templates Twig
- `app/Services/` : logique métier (panier, commande)
- `public/assets/` : CSS/JS/fonts
- `Database/` : scripts SQL (schéma, vues, données, migrations)
- `database.db` : base SQLite

## Notes

- Les emails de réinitialisation / vérification (niveau 3 partie 1) ne sont pas encore implémentés.
- La disponibilité d'un plat est gérée par le champ `desactiver` (`0` = disponible, `1` = indisponible).
