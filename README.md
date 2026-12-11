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

Le test ciblé des réservations et de la migration SQLite s'exécute avec `php tests/seat_reservations.php`.

Le seeder ajoute les données de démonstration et crée, si nécessaire, les comptes administrateur, gestionnaire et utilisateur. Il génère leurs mots de passe aléatoirement et les affiche une seule fois dans le terminal lors de la création. Les comptes existants ne sont pas modifiés. Ce sont des comptes de développement local, à ne pas utiliser en production.

Il fournit aussi 250 clients fictifs, 60 départs (passés et à venir) et 480 réservations variées. Il peut être relancé sans dupliquer ces données.

Bootstrap 5.3.3 et les styles de l’application sont servis localement depuis `public/css/` ; l’interface ne dépend pas d’un CDN.

Le schéma SQLite se trouve dans `database/schema.sql`. La base locale `database/taxi_brousse.sqlite` est créée automatiquement et n'est pas suivie par Git.

Pour servir le projet avec Apache depuis sa racine, activer `mod_rewrite` et autoriser les règles `.htaccess`. Le point d'entrée reste `public/index.php`.

## Authentification

L'inscription publique crée uniquement un compte avec le rôle `utilisateur`. Le rôle est fixé côté serveur; le formulaire public ne permet pas de choisir un rôle. Les visiteurs peuvent consulter les pages publiques sans compte. Les mots de passe sont stockés avec `password_hash()` et vérifiés avec `password_verify()`.

L'administrateur peut créer des comptes gestionnaires ainsi que rechercher, créer et modifier les informations des comptes utilisateurs ordinaires. Les rôles sont fixés à la création par les opérations autorisées; il n'existe pas de fonction permettant de modifier librement le rôle d'un compte existant. Les gestionnaires ne gèrent pas les comptes ni les rôles.

Le seeder crée les comptes de démonstration, dont le premier administrateur local, et affiche leurs mots de passe générés une seule fois dans le terminal. Cette méthode est réservée au développement local. Il n'existe pas de procédure automatique de création du premier administrateur en production; ne pas utiliser les comptes de démonstration en production. La réinitialisation du mot de passe par e-mail est exclue du périmètre actuel.

Chaque compte ayant le rôle `utilisateur` reçoit automatiquement une fiche client liée. Son nom et son adresse e-mail sont synchronisés avec cette fiche lorsqu'ils sont modifiés depuis le profil personnel. Le profil personnel, accessible à tout compte connecté sur `/profile`, permet de modifier le nom, l'adresse e-mail et le mot de passe. Il est distinct de la gestion des fiches clients : toutes les routes `/clients`, y compris l'accès à la fiche liée à son compte, sont réservées aux gestionnaires et administrateurs. Les comptes gestionnaire et administrateur n'ont pas besoin de fiche client.

## Permissions

Les contrôles de rôles sont exécutés côté serveur. Les visiteurs peuvent consulter les départs disponibles; un compte connecté peut réserver pour lui-même, tandis que les gestionnaires et administrateurs peuvent réserver pour tout client.

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Consulter et modifier son profil personnel | Non | Oui | Oui | Oui |
| Après connexion | — | Accueil `/` (provisoire) | Tableau de bord | Tableau de bord |
| Consulter les voyages et places disponibles | Oui | Oui | Oui | Oui |
| Gérer les voyages (départ, capacité, tarif) | Non | Non | Oui | Oui |
| Consulter les clients | Non | Non | Tous | Tous |
| Créer une réservation et choisir les sièges | Non | Pour soi-même | Pour un client | Pour un client |
| Consulter les réservations | Non | Les siennes | Toutes | Toutes |
| Modifier une réservation en attente | Non | Les siennes | Toutes | Toutes |
| Confirmer ou annuler une réservation | Non | Non | Oui | Oui |
| Consulter ou imprimer un billet | Non | Ses billets | Tous | Tous |
| Gérer les comptes | Non | Non | Non | Oui |
| Modifier le rôle d'un compte existant | Non | Non | Non | Non |
| Consulter le tableau de bord | Non | Non | Vue opérationnelle | Vue globale |

En attendant la création de la page de recherche `/trajets`, un compte `utilisateur` est redirigé vers l'accueil `/` après connexion. Il n'a pas de tableau de bord et ne peut pas accéder à `/dashboard`.

Une réservation commence « en attente » et bloque immédiatement les sièges choisis. Un gestionnaire ou administrateur peut la confirmer ou l'annuler; l'annulation libère les sièges. Une réservation en attente ne peut être modifiée que pour son propre compte ou par un rôle de gestion. Les réservations confirmées ne sont pas modifiables; une correction se fait en annulant puis en recréant la réservation.

## Clients

Seuls les gestionnaires et administrateurs peuvent consulter et gérer les fiches clients depuis `/clients`. Les comptes `utilisateur` ne peuvent accéder à aucune route de gestion des clients, y compris à leur fiche client liée ; ils gèrent leurs informations personnelles séparément depuis `/profile`. La recherche, le tri et les filtres sont exécutés côté serveur et la liste est paginée. L'archivage demande confirmation; les commandes restent liées à la fiche archivée et sont conservées. Une fiche liée à un compte utilisateur ne peut pas être archivée. Les formulaires valident les champs côté serveur et affichent les erreurs sans perdre les valeurs saisies.

Les gestionnaires et administrateurs peuvent consulter chaque fiche à l'adresse `/clients/{id}`, avec ses coordonnées et ses commandes avec lignes. Les pages affichent des états vides et des retours de succès ou d'erreur ; les soumissions montrent un état de chargement et empêchent le double envoi. Une page 404 est affichée pour une route inconnue ou un identifiant client non accessible.

L'archivage d'un client ou d'un voyage renseigne `deleted_at` au lieu d'effacer la ligne. Les éléments archivés sont exclus des listes, des choix de client et des nouvelles réservations, mais restent dans la corbeille (`/corbeille`) pour être restaurés. Les commandes et sièges historiques restent liés; l'archivage d'un voyage le désactive et sa restauration le laisse désactivé jusqu'à réactivation. Une fiche client liée à un compte utilisateur ne peut pas être archivée. La suppression définitive depuis la corbeille n'est pas proposée.

## Voyages et réservations

Chaque produit du catalogue représente un départ concret : itinéraire, date/heure, tarif et capacité en places. Les places portent un numéro de siège de 1 à la capacité. Les départs passés et les sièges déjà attribués ne peuvent pas être réservés; le serveur revérifie la disponibilité au moment de l'enregistrement et la base impose l'unicité d'un siège actif pour un départ.

Les utilisateurs ordinaires créent et consultent leurs propres réservations liées à leur fiche client. Les gestionnaires et administrateurs peuvent consulter, créer et gérer les réservations de tous les clients. La réservation conserve le prix unitaire au moment de l'enregistrement; le total affiché est le nombre de sièges multiplié par ce prix. Aucun paiement n'étant enregistré, ce total n'est pas présenté comme une recette encaissée.

Une migration ajoute aux départs existants une date et une capacité par défaut non réservable, puis attribue des numéros de siège aux réservations actives déjà enregistrées sans écraser les données. Pour chaque réservation existante, la capacité minimale devient le nombre de places déjà engagées; le personnel doit vérifier et corriger la capacité réelle avant d'ouvrir ce départ à la vente.

## Historique des changements

La table `audit_logs` conserve les changements importants : création/modification des fiches clients, catégories, voyages et comptes, archivage/restauration, création/modification des réservations et transitions de leur statut. Chaque entrée indique l'acteur, l'action, l'élément visé, la date et des détails limités aux noms de champs ou aux transitions. Aucun mot de passe, jeton ou valeur secrète n'est journalisé. Le journal est accessible aux administrateurs seulement à `/admin/journal`; les changements de statut sont enregistrés dans la même transaction que la mise à jour. La conservation automatique et la purge des entrées ne sont pas encore définies.

## Note de recherche — tableau de bord et accessibilité

### Indicateurs et graphique

- Le tableau de bord compte les clients, les réservations créées aujourd'hui et celles en attente, et présente la valeur des réservations confirmées. La valeur est le montant commandé, pas un montant encaissé; les paiements ne sont pas modélisés.
- Un graphique en barres compare le nombre de réservations créées par jour sur les sept derniers jours. Datawrapper décrit l'usage des barres pour comparer des catégories; source : [Datawrapper Docs — bar chart](https://www.datawrapper.de/docs/how-to-create-a-bar-chart), consultée le 8 décembre 2026.

### Accessibilité

- WAI/WCAG 2.2 demande un contraste minimal de 4.5:1 pour le texte courant et de 3:1 pour le grand texte ; les couleurs atténuées insuffisamment contrastées ont été assombries.
- Le critère 1.4.11 demande 3:1 pour les limites visibles des contrôles et les graphiques essentiels ; les bordures de champs et composants actuels ont été vérifiés et corrigés au besoin.
- Le critère 2.5.8 fixe une cible minimale de 24 × 24 pixels CSS, sauf exceptions ; les contrôles partagés ont été vérifiés et les liens publics agrandis.
- Le critère 1.4.4 demande que le texte puisse être agrandi jusqu'à 200 % sans perte ; les vues concernées et la mise en page responsive ont été vérifiées. Le graphique expose également les nombres et dates en texte; un test navigateur avec lecteur d'écran reste à réaliser.
- Sources : [WAI — Contrast Minimum](https://www.w3.org/WAI/WCAG22/Understanding/contrast-minimum), [WAI — Non-text Contrast](https://www.w3.org/WAI/WCAG22/Understanding/non-text-contrast), [WAI — Target Size (Minimum)](https://www.w3.org/WAI/WCAG22/Understanding/target-size-minimum), [WAI — Resize Text](https://www.w3.org/WAI/WCAG22/Understanding/resize-text), consultées le 8 décembre 2026.
