# TaxiBrousse Manager

Application web de gestion d'une coopérative de taxi-brousse, basée sur Flight PHP et SQLite.

## Prérequis

- PHP 8.2 ou supérieur
- Composer
- Extension PHP `pdo_sqlite`

## Installation et lancement

Les commandes ci-dessous sont destinées au développement local. Ne pas exécuter le seeder en production.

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

L'inscription publique crée uniquement un compte avec le rôle `utilisateur`. Le rôle est fixé côté serveur; le formulaire public ne permet pas de choisir un rôle. Les visiteurs peuvent consulter les pages publiques sans compte. Les mots de passe sont stockés avec `password_hash()` et vérifiés avec `password_verify()`.

L'administrateur peut créer des comptes gestionnaires ainsi que rechercher, créer et modifier les informations des comptes utilisateurs ordinaires. Les rôles sont fixés à la création par les opérations autorisées; il n'existe pas de fonction permettant de modifier librement le rôle d'un compte existant. Les gestionnaires ne gèrent pas les comptes ni les rôles.

Le seeder crée les comptes de démonstration, dont le premier administrateur local, et affiche leurs mots de passe générés une seule fois dans le terminal. Cette méthode est réservée au développement local. Il n'existe pas de procédure automatique de création du premier administrateur en production; ne pas utiliser les comptes de démonstration en production. La réinitialisation du mot de passe par e-mail est exclue du périmètre actuel.

Chaque compte ayant le rôle `utilisateur` reçoit automatiquement une fiche client liée. Son nom et son adresse e-mail sont synchronisés avec cette fiche lorsqu'ils sont modifiés depuis le profil personnel. Le profil personnel, accessible à tout compte connecté sur `/profile`, permet de modifier le nom, l'adresse e-mail et le mot de passe. Il est distinct de la gestion des fiches clients : toutes les routes `/clients`, y compris l'accès à la fiche liée à son compte, sont réservées aux gestionnaires et administrateurs. Les comptes gestionnaire et administrateur n'ont pas besoin de fiche client.

## Permissions

Les règles ci-dessous sont validées comme base de conception. Les contrôles côté serveur des futurs modules de catalogue, trajets, réservations et billets seront ajoutés et testés lorsque leurs routes existeront.

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Consulter et modifier son profil personnel | Non | Oui | Oui | Oui |
| Après connexion | — | Accueil `/` (provisoire) | Tableau de bord | Tableau de bord |
| Consulter le catalogue et les trajets publiés | Oui | Oui | Oui | Oui |
| Gérer le catalogue, les véhicules, les sièges et les trajets | Non | Non | Oui | Oui |
| Consulter les clients | Non | Non | Tous | Tous |
| Créer une réservation | Non | Pour soi-même | Pour un client | Pour un client |
| Consulter les réservations | Non | Les siennes | Toutes | Toutes |
| Modifier une réservation confirmée | Non | Non | Annuler et recréer | Annuler et recréer |
| Annuler une réservation | Non | Non | Oui | Oui |
| Consulter ou imprimer un billet | Non | Ses billets | Tous | Tous |
| Gérer les comptes | Non | Non | Non | Oui |
| Modifier le rôle d'un compte existant | Non | Non | Non | Non |
| Consulter le tableau de bord | Non | Non | Vue opérationnelle | Vue globale |

En attendant la création de la page de recherche `/trajets`, un compte `utilisateur` est redirigé vers l'accueil `/` après connexion. Il n'a pas de tableau de bord et ne peut pas accéder à `/dashboard`.

Une réservation est confirmée automatiquement. L'utilisateur ne peut ni modifier ni annuler une réservation confirmée; une correction doit être faite par un gestionnaire ou administrateur en annulant l'ancienne réservation et en en créant une nouvelle. Les suppressions de données liées à un historique doivent respecter les règles de conservation et privilégier la désactivation.

## Clients

Seuls les gestionnaires et administrateurs peuvent consulter et gérer les fiches clients depuis `/clients`. Les comptes `utilisateur` ne peuvent accéder à aucune route de gestion des clients, y compris à leur fiche client liée ; ils gèrent leurs informations personnelles séparément depuis `/profile`. La recherche, le tri et les filtres sont exécutés côté serveur et la liste est paginée. Les suppressions demandent confirmation ; les commandes sont conservées et leur `client_id` devient `NULL`. Une fiche liée à un compte utilisateur ne peut pas être supprimée. Les formulaires valident les champs côté serveur et affichent les erreurs sans perdre les valeurs saisies.

Les gestionnaires et administrateurs peuvent consulter chaque fiche à l'adresse `/clients/{id}`, avec ses coordonnées et ses commandes avec lignes. Les pages affichent des états vides et des retours de succès ou d'erreur ; les soumissions montrent un état de chargement et empêchent le double envoi. Une page 404 est affichée pour une route inconnue ou un identifiant client non accessible.

## Note de recherche — tableau de bord provisoire et accessibilité

### Indicateurs et graphique

- Le seul indicateur actuellement affiché est le nombre réel de fiches de la table `clients`, calculé par une requête SQL agrégée.
- Les indicateurs de trajets, réservations confirmées, billets valides, places disponibles et véhicules actifs attendent les tables et règles métier validées.
- Les recettes attendent la définition de la règle des paiements réellement encaissés et les données de paiement ; elles ne sont pas estimées à partir des commandes.
- Le graphique validé est le nombre de réservations par jour sur les sept derniers jours ; il n'est pas encore implémenté, car aucune table de réservations ni date de réservation n'est disponible.
- Datawrapper explique la représentation de catégories par des barres ; la forme finale du graphique hebdomadaire reste à confirmer lors de son implémentation. Source : [Datawrapper Docs — bar chart](https://www.datawrapper.de/docs/how-to-create-a-bar-chart), consultée le 8 décembre 2026.

### Accessibilité

- WAI/WCAG 2.2 demande un contraste minimal de 4.5:1 pour le texte courant et de 3:1 pour le grand texte ; les couleurs atténuées insuffisamment contrastées ont été assombries.
- Le critère 1.4.11 demande 3:1 pour les limites visibles des contrôles et les graphiques essentiels ; les bordures de champs et composants actuels ont été vérifiés et corrigés au besoin.
- Le critère 2.5.8 fixe une cible minimale de 24 × 24 pixels CSS, sauf exceptions ; les contrôles partagés ont été vérifiés et les liens publics agrandis.
- Le critère 1.4.4 demande que le texte puisse être agrandi jusqu'à 200 % sans perte ; les vues concernées et la mise en page responsive ont été vérifiées. L'accessibilité du futur graphique restera à tester.
- Sources : [WAI — Contrast Minimum](https://www.w3.org/WAI/WCAG22/Understanding/contrast-minimum), [WAI — Non-text Contrast](https://www.w3.org/WAI/WCAG22/Understanding/non-text-contrast), [WAI — Target Size (Minimum)](https://www.w3.org/WAI/WCAG22/Understanding/target-size-minimum), [WAI — Resize Text](https://www.w3.org/WAI/WCAG22/Understanding/resize-text), consultées le 8 décembre 2026.
