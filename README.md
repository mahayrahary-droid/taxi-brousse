# TaxiBrousse Manager

Application web de gestion d'une coopérative de taxi-brousse, basée sur Flight PHP et SQLite.

## Prérequis

- PHP 8.2 ou supérieur
- Composer
- Extension PHP `pdo_sqlite`

## Installation et lancement

```sh
composer install
php database/seed.php
php -S 127.0.0.1:8000 -t public
```

Ouvrir ensuite <http://127.0.0.1:8000>. Le point d'entrée est `public/index.php`.

Le seeder ajoute les données de démonstration et crée, si nécessaire, les comptes administrateur, gestionnaire et utilisateur. Il génère leurs mots de passe aléatoirement et les affiche une seule fois dans le terminal lors de la création. Les comptes existants ne sont pas modifiés. Ce sont des comptes de développement local, à ne pas utiliser en production.

Bootstrap 5.3.3 et les styles de l’application sont servis localement depuis `public/css/` ; l’interface ne dépend pas d’un CDN.

Le schéma SQLite se trouve dans `database/schema.sql`. La base locale `database/taxi_brousse.sqlite` est créée automatiquement et n'est pas suivie par Git.

Pour servir le projet avec Apache depuis sa racine, activer `mod_rewrite` et autoriser les règles `.htaccess`. Le point d'entrée reste `public/index.php`.

## Authentification

L'inscription publique crée uniquement un compte utilisateur. Les visiteurs peuvent consulter les pages publiques sans compte. Les mots de passe sont stockés avec `password_hash()`.

Les comptes administrateur et gestionnaire de démonstration sont créés par le seeder décrit plus haut. Les accès sont contrôlés par rôle ; l'inscription publique ne permet pas de choisir un rôle et la gestion des comptes sera ajoutée dans une étape ultérieure.

Chaque compte ayant le rôle `utilisateur` reçoit automatiquement une fiche client liée. Son téléphone est facultatif à l'inscription et peut être renseigné ensuite depuis `/clients`. L'utilisateur ne peut consulter et modifier que sa propre fiche ; les gestionnaires et administrateurs peuvent gérer les fiches. Les comptes gestionnaire et administrateur n'ont pas besoin de fiche client.

## Clients

Les gestionnaires et administrateurs peuvent créer, modifier et supprimer des fiches clients non liées depuis `/clients`. La recherche, le tri et les filtres sont exécutés côté serveur et la liste est paginée. Les suppressions demandent confirmation ; les commandes sont conservées et leur `client_id` devient `NULL`. Une fiche liée à un compte utilisateur ne peut pas être supprimée. Les formulaires valident les champs côté serveur et affichent les erreurs sans perdre les valeurs saisies.

Chaque client possède une fiche à l'adresse `/clients/{id}` avec ses coordonnées et ses commandes avec lignes. Les pages affichent des états vides et des retours de succès ou d'erreur ; les soumissions montrent un état de chargement et empêchent le double envoi. Une page 404 est affichée pour une route inconnue ou un identifiant client non accessible.
