# Suivi d'avancement du binôme : niveau 2

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | mahayrahary-droid |
| ETU 1 (numéro étudiant du membre 1) | 4128 |
| Membre 2 (user git) | Mikoja |
| ETU 2 (numéro étudiant du membre 2) | 3923 |
| Contexte choisi (gargote, papeterie, autre) | Taxi-brousse |
| Nom du projet | TaxiBrousse Manager |
| Adresse du dépôt Git | https://github.com/mahayrahary-droid/taxi-brousse |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [x] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [x] Les rôles et la protection des routes fonctionnent
- [x] Les clients : liste, détail, création, modification et suppression avec confirmation
- [x] La base SQLite se recrée à partir de `database/schema.sql` et `database/seed.php`
- [x] Le `README` permet de lancer le projet

**Points encore à vérifier :** les tests de bout en bout dans un navigateur, la démonstration complète, les maquettes et la note de recherche restent à faire. Le niveau 2 comporte désormais les écrans de catégories et de départs, les réservations avec sièges numérotés et le tableau de bord; les essais réalisés sont des vérifications PHP/SQLite, pas encore des tests navigateur. Depuis le 2026-12-11, les clients et voyages sont archivables/restaurables et les changements importants sont enregistrés dans le journal.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | Terminé (à tester au navigateur) | 2026-12-09 |
| 2 | Réservations et lignes | Terminé (à tester au navigateur) | 2026-12-09 |
| 3 | Tri, recherche et filtres | Terminé (à tester au navigateur) | 2026-12-09 |
| 4 | Formulaires complets | En cours | — |
| 5 | Suppression logique et suppression définitive | Terminé (clients/voyages archivables) | 2026-12-11 |
| 6 | Tableau de bord | Terminé (à tester au navigateur) | 2026-12-09 |
| 7 | Profil et paramètres | Terminé | 2026-12-09 |
| 8 | Navigation et retours à l'utilisateur | Terminé (à tester au navigateur) | 2026-12-09 |
| 9 | Design finalisé | En cours | — |
| 10 | Jalon final et démonstration | À faire | — |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | [x] | 2026-12-08 | 4128 |
| Liste des départs avec leur catégorie, tarif et places disponibles | [x] | 2026-12-09 | 4128 |
| Détail d'un départ et accès à la réservation | [x] | 2026-12-09 | 4128 |
| Création et modification d'un départ (itinéraire, horaire, tarif, capacité) | [x] | 2026-12-09 | 4128 |
| Droits : consultation publique, gestion réservée au gestionnaire/administrateur | [x] | 2026-12-09 | 4128 |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

Le schéma impose un nom de catégorie unique sans distinction de casse; chaque départ référence une catégorie existante, qui ne peut pas être supprimée tant qu'elle est utilisée. Le tarif est un entier positif ou nul. Le stock générique n'est pas requis : la capacité réelle du véhicule est enregistrée par départ, et chaque siège actif ne peut être attribué qu'une fois pour ce départ.

---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [x] | 2026-12-08 | 4128 |
| Création d'une réservation et sélection de sièges pour un ou plusieurs départs | [x] | 2026-12-09 | 4128 |
| Prix du départ copié dans la ligne (`prix_unitaire`) | [x] | 2026-12-09 | 4128 |
| Total calculé depuis les lignes et prix historique conservé | [x] | 2026-12-09 | 4128 |
| Statuts `en_attente`, `confirmee`, `annulee` et transitions autorisées | [x] | 2026-12-09 | 4128 |
| Liste et détail d'une réservation avec client, lignes et sièges | [x] | 2026-12-09 | 4128 |
| Un utilisateur ne consulte/modifie que ses propres réservations | [x] | 2026-12-09 | 4128 |
| Annulation par le gestionnaire et libération des sièges | [x] | 2026-12-09 | 4128 |

La réservation copie le tarif courant dans `lignes_commande.prix_unitaire`; le total et le paiement utilisent ensuite ce tarif historique. Les nouvelles commandes sont confirmées automatiquement. La migration conserve les anciennes commandes sans paiement artificiel et laisse leur échéance inconnue (`NULL`) si aucune date fiable n'existait. Les paiements espèces ont un historique immuable et un reçu imprimable. Le navigateur n'a pas encore fait l'objet d'un test d'accès croisé.

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

Le total est la somme de `quantite × prix_unitaire` des lignes; l'écran le calcule depuis les lignes enregistrées. Chaque siège choisi correspond à une unité de quantité. Le prix est copié à la réservation pour qu'une modification ultérieure du tarif du départ ne change pas le montant historique.

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

Vérification code : les routes des utilisateurs ordinaires imposent la fiche client issue de leur propre compte et filtrent les réservations par ce client; les gestionnaires/administrateurs ont accès à l'ensemble. Le test d'accès croisé depuis un navigateur reste à réaliser.

---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne côté serveur dans la liste des clients | [x] | 2026-12-08 | 4128 |
| Recherche textuelle des clients (à la soumission, sans délai automatique) | [x] | 2026-12-08 | 4128 |
| Filtre des clients avec ou sans commandes | [x] | 2026-12-08 | 4128 |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [x] | 2026-12-08 | 4128 |
| Message clair quand aucun résultat ne correspond | [x] | 2026-12-08 | 4128 |

Pour les clients, le navigateur envoie `q`, `filtre`, `tri`, `ordre` et `page` dans une requête GET. Le contrôleur valide les options autorisées puis appelle `Client::paginate`; le modèle construit une requête SQL préparée avec filtre, tri et pagination côté serveur. Les paramètres restent dans l'URL; le formulaire ne déclenche pas de recherche temporisée.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** non réalisé; le jeu de démonstration comprend 25 fiches clients et aucun temps de réponse n'a été mesuré.

Les catégories, départs et réservations ont aussi des requêtes serveur filtrées, triées et paginées. Le test SQLite `tests/seat_reservations.php` couvre la migration répétée, l'attribution de sièges, le rejet d'un siège occupé ou hors capacité, la libération après annulation et le prix historique.

---

## Étape 4 : Formulaires complets

- [ ] Message d'erreur affiché près du champ concerné
- [x] Saisie conservée après une erreur
- [x] Protection contre le double envoi (bouton désactivé ou jeton)
- [x] Validation côté serveur au moins aussi stricte que côté client
- [x] Règles de validation des formulaires implémentés listées dans le tableau ci-dessous

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Client (création/modification) | Nom obligatoire, 100 caractères max.; téléphone obligatoire, 30 caractères max.; e-mail facultatif et valide (254 caractères max.); adresse 255 caractères max. | Message d'erreur compréhensible; saisie conservée. |
| Inscription / profil | Nom et e-mail valides; mot de passe d'au moins 8 caractères; confirmation; mot de passe actuel requis pour les changements sensibles. | Message d'erreur compréhensible; saisie conservée sauf mot de passe. |
| Départ | Nom, catégorie existante, prix entier positif ou nul, date/heure valide, capacité entière positive et non inférieure au plus grand siège réservé. | Message compréhensible et saisie conservée. |
| Réservation | Client autorisé, départ actif et futur, sièges dans la capacité, un seul siège par réservation active, prix historique copié en transaction. | Une place déjà prise déclenche un message de conflit sans créer de réservation partielle. |

---

## Étape 5 : Suppression logique et suppression définitive

- [x] Champ `deleted_at` présent sur les clients et produits (voyages)
- [x] L'archivage remplit `deleted_at` au lieu d'effacer la ligne
- [x] Les listes, recherches, sélections et nouvelles réservations ignorent les lignes archivées
- [ ] Suppression définitive réservée à l'administrateur
- [x] Règle appliquée aux données liées (archivage conservant les références historiques) documentée

**Règle choisie pour les données liées et justification :**

Les fiches client non liées et les voyages sont archivés après confirmation dans `deleted_at`; ils sont masqués des vues actives et restaurables depuis `/corbeille`. Les commandes, lignes et sièges restent liés, sans libération implicite des places. Une fiche liée à un compte utilisateur ne peut pas être archivée. Un voyage restauré reste désactivé jusqu'à réactivation. La suppression définitive depuis la corbeille n'est pas implémentée.

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Réservations du jour | [x] | 2026-12-09 | 3923 |
| Valeur des réservations confirmées (pas une recette encaissée) | [x] | 2026-12-09 | 3923 |
| Réservations en attente | [x] | 2026-12-09 | 3923 |
| Choix de la période | [ ] | — | — |
| Graphique de réservations par jour sur sept jours | [x] | 2026-12-09 | 3923 |
| Vérification des totaux avec les listes | [x] | 2026-12-09 | 3923 |

**Type de graphique choisi et justification :** graphique en barres pour comparer les nombres de réservations par jour; les valeurs et dates restent aussi disponibles en texte. Source : [Datawrapper Docs — bar chart](https://www.datawrapper.de/docs/how-to-create-a-bar-chart). La valeur des réservations confirmées ne représente pas des paiements encaissés.

**Requête SQL principale du tableau de bord (à coller) :**

```sql
SELECT COUNT(*) FROM commandes
WHERE date(date_commande) = date('now');
```

---

## Étape 7 : Profil et paramètres

- [x] Modification du nom et de l'e-mail
- [x] Changement de mot de passe avec saisie de l'ancien
- [x] Aucun champ « rôle » accepté dans une requête de profil
- [ ] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** le code du profil ne met à jour que le nom, l'e-mail et le mot de passe et exige le mot de passe actuel pour les changements sensibles. Un test dédié d'injection du champ `role` reste à documenter.

---

## Étape 8 : Navigation et retours à l'utilisateur

- [ ] Fil d'Ariane sur les écrans de détail et de formulaire
- [ ] Retour arrière et rafraîchissement sans perte de contexte
- [x] Messages de succès et d'erreur pour les écrans implémentés (clients, comptes et profil)
- [x] Indicateur de chargement ou retour visuel après une action
- [x] État « liste vide » avec consigne
- [ ] Aucune trace technique affichée à l'utilisateur
- [ ] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** l'application isolée a été testée en navigateur pour la connexion utilisateur, la liste des voyages, la réservation du siège 3, le détail de commande et la page 404. Le siège réservé a disparu immédiatement de la liste suivante des places disponibles. Le lien 404 a été corrigé pour rediriger les utilisateurs ordinaires vers l'accueil au lieu de `/dashboard`. Les tests avec retour/rafraîchissement restent à étendre sur les formulaires clients.

---

## Étape 9 : Design finalisé

- [ ] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [ ] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [ ] Contraste du texte vérifié avec un outil (valeur mesurée : non consignée)
- [x] Affichage correct sur téléphone
- [ ] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :**

Le README consigne les critères WCAG 2.2 utilisés (4,5:1 pour le texte courant, 3:1 pour les grands textes et certains composants, cible tactile de 24 × 24 px CSS). L'outil de mesure et les valeurs exactes de contraste restent à consigner; aucun test avec une personne extérieure n'est documenté.

---

## Étape 10 : Jalon final et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `database/schema.sql` et `database/seed.php` à jour
- [ ] Maquettes et charte ajoutées au dépôt
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration réalisé sans erreur :**

- [x] S'inscrire, puis se connecter — connexion utilisateur vérifiée dans l'application isolée
- [ ] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [x] Créer une réservation avec sélection du siège 3 pour un départ — résultat vérifié dans le navigateur
- [x] Filtrer et trier la liste des départs, puis ouvrir le détail de la réservation
- [ ] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [ ] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [ ] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [ ] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit de référence : https://github.com/mahayrahary-droid/taxi-brousse/commit/074220bc80e6e373cb941fb28d86c1e95cfe2eba**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Niveau 1–2 | GitHub Copilot | Aide à l'implémentation et au débogage des routes clients | Tests ciblés des routes et de la base SQLite; `php -l`, `node --check` et `git diff --check`. | Les permissions ont été ajustées au besoin du projet; le test de mise à jour a été relancé avec une adresse e-mail valide après avoir repéré une adresse de test invalide. |
| Réservations niveau 2 | GitHub Copilot | Implémentation de départs avec capacité, sélection de sièges numérotés et règles de disponibilité | `php tests/seat_reservations.php`, lint PHP, `node --check` et `git diff --check`; tests navigateur non terminés. | Le binôme a choisi un produit par départ et des sièges numérotés; l'annulation libère les sièges et la migration affecte les commandes historiques. |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Un premier test de mise à jour utilisait `a-new@test` et échouait parce que cette adresse ne passe pas la validation d'e-mail. La vérification du message d'erreur a montré que le test, et non la mise à jour, était en cause; il a été relancé avec `a-new@example.test`.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

Une clé étrangère relie une fiche à un compte et un index unique empêche de lier plusieurs fiches au même compte. Des déclencheurs SQLite créent automatiquement la fiche d'un nouvel utilisateur et empêchent de supprimer ou détacher sa fiche tant qu'il garde ce rôle.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 2026-12-08 | Non chronométrée | Routes et pages clients, recherche/tri/filtres/pagination, détails et commandes liées, formulaires, confirmation de suppression, états de page, seeder et migration de la base. | Produits et catégories avec écrans, gestion complète des commandes, tests navigateur et démonstration. | Dépendances Composer absentes lors des tests ciblés; aucune durée notée. |
| 2026-12-09 | Non chronométrée | Clarification des rôles et du profil, gestion des comptes; écrans catégories/départs et réservations par sièges, dashboard, migration idempotente et tests SQLite ciblés. | Essais navigateur, tests croisés de permissions, maquettes, note de recherche et démonstration. | Navigateur local indisponible durant la vérification; vérifier la capacité réelle des voyages migrés avec le binôme. |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 — mahayrahary-droid (ETU 4128) | Routes et pages clients; recherche, tri, filtre, pagination et détails; schéma des clients, catégories, produits, commandes et lignes; migration et seeder, avec vérification commune des données. |
| Membre 2 — Mikoja (ETU 3923) | Authentification, rôles, gestion des comptes, profil et tableau de bord; participation commune à l'intégration et à l'accessibilité. |

---

## Bilan du binôme

**Points réussis :** authentification et contrôle des rôles; gestion des clients et du catalogue; réservations de sièges avec détection des conflits, annulation et libération; tableau de bord et migration/test SQLite. À confirmer par les deux membres.

**Difficultés principales du projet :** faire évoluer une base SQLite existante sans perdre ses données, migrer les anciennes réservations sans choix de siège, traiter les conflits de sièges et vérifier les handlers malgré l'absence de tests navigateur en cette séance. À confirmer par les deux membres.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** une route associe une adresse et une méthode HTTP à une action; un formulaire envoie des données qui doivent être validées côté serveur; les requêtes SQL préparées et les contraintes de la base protègent et relient les données. À reformuler par chacun avec ses propres mots.

**Points à reprendre avec l'enseignant :** validation du périmètre taxi-brousse et des choix de rôles; attentes sur la suppression logique; règles métier et indicateurs du tableau de bord; format attendu de la note de recherche et niveau de preuve requis pour les tests. À confirmer avec l'enseignant.
