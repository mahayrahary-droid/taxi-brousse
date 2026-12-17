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
Le test de la réinitialisation simulée, des limites de demandes et de la compatibilité de sa migration s'exécute avec `php tests/password_reset.php`.
Le test des préférences, des alertes, des suppressions définitives et de l'idempotence s'exécute avec `php tests/new_features.php`.
Le test de concurrence des sièges et des paiements s'exécute avec `php tests/payment_concurrency.php` (extension PHP `pcntl` requise). Ces tests utilisent uniquement des bases SQLite en mémoire ou temporaires.

Le seeder ajoute les données de démonstration et crée, si nécessaire, les comptes administrateur, gestionnaire et utilisateur. Il génère leurs mots de passe aléatoirement et les affiche une seule fois dans le terminal lors de la création. Les comptes existants ne sont pas modifiés. Ce sont des comptes de développement local, à ne pas utiliser en production.

Il fournit aussi 250 clients fictifs, 60 départs (passés et à venir) et 480 réservations variées. Il peut être relancé sans dupliquer ces données.

Bootstrap 5.3.3 et les styles de l’application sont servis localement depuis `public/css/` ; l’interface ne dépend pas d’un CDN.

Le schéma SQLite se trouve dans `database/schema.sql`. La base locale `database/taxi_brousse.sqlite` est créée automatiquement et n'est pas suivie par Git.

Pour servir le projet avec Apache depuis sa racine, activer `mod_rewrite` et autoriser les règles `.htaccess`. Le point d'entrée reste `public/index.php`.

## Authentification

L'inscription publique crée uniquement un compte avec le rôle `utilisateur`. Le rôle est fixé côté serveur; le formulaire public ne permet pas de choisir un rôle. Les visiteurs peuvent consulter les pages publiques sans compte. Les mots de passe sont stockés avec `password_hash()` et vérifiés avec `password_verify()`.

L'administrateur peut créer des comptes gestionnaires ainsi que rechercher, créer et modifier les informations des comptes utilisateurs ordinaires. Depuis la modification d'un compte utilisateur, il peut aussi changer son rôle (`utilisateur`, `gestionnaire` ou `administrateur`) ; le changement est journalisé et il ne peut pas modifier son propre rôle. Les gestionnaires ne gèrent pas les comptes ni les rôles.

Le seeder crée les comptes de démonstration, dont le premier administrateur local, et affiche leurs mots de passe générés une seule fois dans le terminal. Cette méthode est réservée au développement local. Il n'existe pas de procédure automatique de création du premier administrateur en production; ne pas utiliser les comptes de démonstration en production. La réinitialisation du mot de passe par e-mail est simulée localement : le lien est enregistré dans un e-mail simulé consultable après la demande, sans envoi réel. Les jetons sont stockés sous forme d'empreinte, expirent après 30 minutes et ne sont utilisables qu'une seule fois.

La boîte `/emails` contient des e-mails simulés enregistrés localement dans SQLite; aucun courriel n'est envoyé et aucun service externe n'est utilisé. Les comptes reçoivent des messages lors de leur création, de la modification de leurs informations ou du changement de leur mot de passe. Les clients ayant un compte lié reçoivent aussi les notifications de réservation et de paiement. L'administrateur peut consulter tous les messages; les gestionnaires et utilisateurs ne voient que les leurs. Le compteur du menu reste personnel pour chaque rôle. Les avis de retard sont créés à l'ouverture de la boîte de réception, une seule fois par réservation; ils ne changent pas son statut et ne libèrent pas ses places.

La vérification de l'adresse e-mail est exclue du périmètre actuel. La langue et les préférences d'affichage peuvent être enregistrées depuis `/preferences` pour les langues française et malgache.

Les préférences personnelles sont accessibles à tout compte connecté sur `/preferences`. La langue (`fr` ou `mg`) et l'affichage des alertes du tableau de bord sont enregistrés côté serveur dans `user_preferences`, donc retrouvés à chaque connexion et depuis un autre navigateur. La traduction couvre les libellés principaux de la navigation, du tableau de bord et de la page de préférences; les messages métier détaillés restent en français.

Chaque compte ayant le rôle `utilisateur` reçoit automatiquement une fiche client liée. Son nom et son adresse e-mail sont synchronisés avec cette fiche lorsqu'ils sont modifiés depuis le profil personnel. Le profil personnel, accessible à tout compte connecté sur `/profile`, permet de modifier le nom, l'adresse e-mail et le mot de passe. Il est distinct de la gestion des fiches clients : toutes les routes `/clients`, y compris l'accès à la fiche liée à son compte, sont réservées aux gestionnaires et administrateurs. Les comptes gestionnaire et administrateur n'ont pas besoin de fiche client.

## Permissions

Les contrôles de rôles sont exécutés côté serveur. Les visiteurs peuvent consulter les départs disponibles; un compte connecté peut réserver pour lui-même, tandis que les gestionnaires et administrateurs peuvent réserver pour tout client.

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Consulter et modifier son profil personnel | Non | Oui | Oui | Oui |
| Gérer ses préférences de langue et d'alertes | Non | Oui | Oui | Oui |
| Après connexion | — | Accueil `/` (provisoire) | Tableau de bord | Tableau de bord |
| Consulter les voyages et places disponibles | Oui | Oui | Oui | Oui |
| Gérer les voyages (départ, capacité, tarif) | Non | Non | Oui | Oui |
| Consulter les clients | Non | Non | Tous | Tous |
| Créer une réservation et choisir les sièges | Non | Pour soi-même | Pour un client | Pour un client |
| Consulter les réservations | Non | Les siennes | Toutes | Toutes |
| Modifier une réservation en attente | Non | Les siennes | Toutes | Toutes |
| Confirmer une ancienne réservation en attente | Non | Non | Oui | Oui |
| Annuler une réservation impayée | Non | Non | Oui | Non |
| Annuler une réservation payée | Non | Non | Non | Non |
| Enregistrer un paiement reçu en espèces | Non | Non | Oui | Oui |
| Consulter ou imprimer un reçu | Non | Les siens | Tous | Tous |
| Gérer les comptes | Non | Non | Non | Oui |
| Modifier le rôle d'un compte existant | Non | Non | Non | Oui, sauf son propre rôle |
| Consulter le tableau de bord | Non | Non | Vue opérationnelle | Vue globale |
| Supprimer définitivement une fiche archivée sans données liées | Non | Non | Non | Oui |

En attendant la création de la page de recherche `/trajets`, un compte `utilisateur` est redirigé vers l'accueil `/` après connexion. Il n'a pas de tableau de bord et ne peut pas accéder à `/dashboard`.

Une nouvelle réservation est automatiquement confirmée dans la même transaction que ses lignes et ses sièges. Elle peut rester impayée. Les réservations historiques en attente conservent leur statut. Une ancienne réservation en attente peut être modifiée par son propriétaire ou le personnel autorisé.

Le formulaire de nouvelle réservation porte un jeton d'idempotence aléatoire, protégé par un index unique partiel dans `commandes`. Si le même formulaire est renvoyé après une réponse perdue ou un double clic, la commande existante est retrouvée et aucune deuxième réservation n'est créée.

## Clients

Seuls les gestionnaires et administrateurs peuvent consulter et gérer les fiches clients depuis `/clients`. Les comptes `utilisateur` ne peuvent accéder à aucune route de gestion des clients, y compris à leur fiche client liée ; ils gèrent leurs informations personnelles séparément depuis `/profile`. La recherche, le tri et les filtres sont exécutés côté serveur et la liste est paginée. L'archivage demande confirmation; les commandes restent liées à la fiche archivée et sont conservées. Une fiche liée à un compte utilisateur ne peut pas être archivée. Les formulaires valident les champs côté serveur et affichent les erreurs sans perdre les valeurs saisies.

Les gestionnaires et administrateurs peuvent consulter chaque fiche à l'adresse `/clients/{id}`, avec ses coordonnées et ses commandes avec lignes. Les pages affichent des états vides et des retours de succès ou d'erreur ; les soumissions montrent un état de chargement et empêchent le double envoi. Une page 404 est affichée pour une route inconnue ou un identifiant client non accessible.

L'archivage d'un client ou d'un voyage renseigne `deleted_at` au lieu d'effacer la ligne. Les éléments archivés sont exclus des listes, des choix de client et des nouvelles réservations, mais restent dans la corbeille (`/corbeille`) pour être restaurés. Les commandes et sièges historiques restent liés; l'archivage d'un voyage le désactive et sa restauration le laisse désactivé jusqu'à réactivation. Une fiche client liée à un compte utilisateur ne peut pas être archivée.

La suppression définitive est réservée aux administrateurs et uniquement depuis la corbeille. Une fiche client liée à un compte utilisateur ou possédant des commandes est refusée, de même qu'un voyage possédant des lignes ou des sièges réservés. Une suppression autorisée efface la ligne et journalise l'action (`client.permanently_deleted` ou `trip.permanently_deleted`) pour conserver la trace de l'opération.

## Voyages et réservations

Chaque produit du catalogue représente un départ concret : itinéraire, date/heure, tarif et capacité en places. Les places portent un numéro de siège de 1 à la capacité. Les départs passés et les sièges déjà attribués ne peuvent pas être réservés; le serveur revérifie la disponibilité au moment de l'enregistrement et la base impose l'unicité d'un siège actif pour un départ.

Les utilisateurs ordinaires créent et consultent leurs propres réservations liées à leur fiche client. Les gestionnaires et administrateurs peuvent consulter et créer des réservations pour tous les clients. Chaque départ doit avoir un tarif supérieur à zéro ariary, validé côté serveur et dans SQLite. La réservation conserve le prix unitaire au moment de l'enregistrement; le total à payer est la somme des quantités multipliées par ces prix historiques.

### Paiements en espèces

Les paiements sont exclusivement en espèces, intégralement et sans acompte. Un gestionnaire ou un administrateur les enregistre après réception réelle de l'argent; l'utilisateur ne peut pas déclarer lui-même un paiement. Une commande ne peut avoir qu'un seul paiement. La table `paiements` conserve le montant, l'heure, le mode et le compte du membre du personnel qui l'a enregistré. Les reçus sont consultables et imprimables depuis la commande. Un paiement ne peut pas être modifié ou supprimé depuis l'application. Aucun paiement par carte ou Mobile Money, remboursement ou annulation de commande payée n'est prévu.

Le paiement doit être reçu dans les 48 heures après la réservation, ou avant l'heure du départ si elle arrive plus tôt. Une réservation impayée après cette échéance reste confirmée et ses sièges restent bloqués, mais elle est signalée en retard. Il n'y a pas d'annulation automatique. Seul un gestionnaire peut annuler une commande impayée; l'administrateur ne le peut pas. Après échéance, le système refuse l'enregistrement du paiement et le gestionnaire doit traiter la réservation.

Les anciennes commandes sont conservées sans paiement créé artificiellement. Leur échéance reste vide lorsque les données historiques ne permettent pas de la déterminer avec certitude; elles ne sont alors pas signalées en retard automatiquement. Si la base contient déjà un départ dont le tarif est nul ou négatif, la migration s'arrête sans modifier les données : le tarif doit être vérifié et corrigé avec le binôme avant de relancer l'application.

Toutes les dates métier utilisent le fuseau `Indian/Antananarivo` et le format `YYYY-MM-DD HH:MM:SS` dans SQLite.

Les billets ne sont pas encore implémentés; le reçu de paiement ne constitue pas un billet.

Une migration ajoute aux départs existants une date et une capacité par défaut non réservable, puis attribue des numéros de siège aux réservations actives déjà enregistrées sans écraser les données. Pour chaque réservation existante, la capacité minimale devient le nombre de places déjà engagées; le personnel doit vérifier et corriger la capacité réelle avant d'ouvrir ce départ à la vente.

## Historique des changements

La table `audit_logs` conserve les changements importants : création/modification des fiches clients, catégories, voyages et comptes, changements de rôle, archivage/restauration, création/modification des réservations, transitions de leur statut, réinitialisations de mot de passe et connexions échouées. Chaque entrée indique l'acteur, l'action, l'élément visé, la date et des détails limités aux noms de champs ou aux transitions. Aucun mot de passe, jeton ou valeur secrète n'est journalisé. Le journal est accessible aux administrateurs seulement à `/admin/journal`, avec pagination et filtres par action, utilisateur et date. Les préférences modifiées et les suppressions définitives y sont également enregistrées. Les changements de statut sont enregistrés dans la même transaction que la mise à jour et leur historique chronologique est affiché dans le détail d'une commande. La conservation automatique et la purge des entrées ne sont pas encore définies.

## Tableau de bord, alertes et hors ligne

Le tableau de bord affiche deux alertes calculées côté serveur : les voyages actifs dont les places restantes représentent moins de 25 % de la capacité, et les commandes non annulées, impayées et dont l'échéance est dépassée. Chaque alerte indique un nombre et renvoie vers une liste filtrée (`/produits?stock=bas` ou `/commandes?paiement=en_retard`). Le texte et les icônes ne reposent pas sur la couleur seule. Les alertes peuvent être masquées par préférence; un message renvoie alors vers `/preferences`.

La gestion hors ligne est volontairement limitée : aucune page n'est mise en cache et aucune synchronisation en arrière-plan n'est effectuée. Quand le navigateur signale la perte du réseau, la bannière explique que la saisie est conservée et un bouton `Réessayer` renvoie le formulaire une fois la connexion revenue. Les valeurs restent dans le formulaire tant que la page n'est pas rechargée. Le jeton d'idempotence évite qu'un renvoi après une réponse incertaine crée un doublon.

## Note de recherche — tableau de bord et accessibilité

### Indicateurs et graphique

- Le tableau de bord compte les clients, les réservations créées aujourd'hui et celles en attente, et présente la valeur des réservations confirmées. Cette valeur décrit les commandes, pas les espèces encaissées.
- Un graphique en barres compare le nombre de réservations créées par jour sur les sept derniers jours. Datawrapper décrit l'usage des barres pour comparer des catégories; source : [Datawrapper Docs — bar chart](https://www.datawrapper.de/docs/how-to-create-a-bar-chart), consultée le 8 décembre 2026.

### Accessibilité

- WAI/WCAG 2.2 demande un contraste minimal de 4.5:1 pour le texte courant et de 3:1 pour le grand texte ; les couleurs atténuées insuffisamment contrastées ont été assombries.
- Le critère 1.4.11 demande 3:1 pour les limites visibles des contrôles et les graphiques essentiels ; les bordures de champs et composants actuels ont été vérifiés et corrigés au besoin.
- Le critère 2.5.8 fixe une cible minimale de 24 × 24 pixels CSS, sauf exceptions ; les contrôles partagés ont été vérifiés et les liens publics agrandis.
- Le critère 1.4.4 demande que le texte puisse être agrandi jusqu'à 200 % sans perte ; les vues concernées et la mise en page responsive ont été vérifiées. Le graphique expose également les nombres et dates en texte; un test navigateur avec lecteur d'écran reste à réaliser.
- Sources : [WAI — Contrast Minimum](https://www.w3.org/WAI/WCAG22/Understanding/contrast-minimum), [WAI — Non-text Contrast](https://www.w3.org/WAI/WCAG22/Understanding/non-text-contrast), [WAI — Target Size (Minimum)](https://www.w3.org/WAI/WCAG22/Understanding/target-size-minimum), [WAI — Resize Text](https://www.w3.org/WAI/WCAG22/Understanding/resize-text), consultées le 8 décembre 2026.
