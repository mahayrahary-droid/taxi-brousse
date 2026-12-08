# TaxiBrousse Manager

Application web de gestion d'une coopérative de taxi-brousse, basée sur Flight PHP et SQLite.

## Prérequis

- PHP 8.2 ou supérieur
- Composer
- Extension PHP `pdo_sqlite`

## Installation et lancement

```sh
composer install
php -S 127.0.0.1:8000 -t public
```

Ouvrir ensuite <http://127.0.0.1:8000>. Le point d'entrée est `public/index.php`.

Bootstrap 5.3.3 et les styles de l’application sont servis localement depuis `public/css/` ; l’interface ne dépend pas d’un CDN.

Le schéma SQLite se trouve dans `database/schema.sql`. La base locale `database/taxi_brousse.sqlite` est créée automatiquement et n'est pas suivie par Git.

Pour servir le projet avec Apache depuis sa racine, activer `mod_rewrite` et autoriser les règles `.htaccess`. Le point d'entrée reste `public/index.php`.

## Authentification

L'inscription publique crée uniquement un compte utilisateur. Les visiteurs peuvent consulter les pages publiques sans compte. Les mots de passe sont stockés avec `password_hash()`.

Le premier compte administrateur doit être ajouté manuellement à la base SQLite avec un mot de passe haché. Les accès administrateur et gestionnaire sont contrôlés par rôle ; la gestion des comptes sera ajoutée dans une étape ultérieure.

## Clients

Les utilisateurs connectés peuvent consulter `/clients`, rechercher un client par nom, e-mail ou téléphone, filtrer selon la présence de commandes, trier la liste et la parcourir par pages. Chaque client possède une fiche à l'adresse `/clients/{id}` qui affiche ses coordonnées et ses commandes avec leurs lignes. Une page 404 est affichée pour une route inconnue ou un identifiant client inexistant.
