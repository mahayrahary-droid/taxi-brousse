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

La base SQLite est créée automatiquement dans `storage/taxi-brousse.sqlite` lors de la première connexion. Le fichier de base de données et les dépendances Composer installées ne sont pas suivis par Git.
