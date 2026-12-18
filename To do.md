# Todo — TaxiBrousse Manager

**Projet en binôme · ITUniversity · Décembre 2026**

## Contexte et choix du binôme

- [x] Retenir le taxi-brousse comme contexte métier.
- [x] Retenir pour le niveau 2 le périmètre clients, catégories, produits/services et commandes avec lignes.
- [ ] Justifier les choix d'outils et de bibliothèques dans la note de recherche.
- [x] Signaler dans la documentation les décisions encore ouvertes et les fonctionnalités non réalisées.

**Socle technique retenu :** Flight PHP, PHP, SQLite, HTML, CSS et Bootstrap 5.3.3. Le projet est déjà initialisé avec Flight et SQLite.

## Organisation du binôme

Les noms ci-dessous reprennent ceux utilisés dans la répartition initiale du projet.

| Responsable | Chantier principal | Tâches du todo |
|---|---|---|
| **Mikoja (ETU 3923)** | Comptes, sécurité et pilotage | Authentification et rôles ; gestion des comptes ; profil ; tableau de bord. |
| **mahayrahary-droid (ETU 4128)** | Fonctionnalités métier et données | Routes et pages clients ; recherche, filtres, pagination et détails ; schéma, migration et seeder des catégories, produits, commandes et lignes. |
| **Ensemble** | Conception, intégration et rendu | Périmètre, matrice des permissions, validation du modèle de données, maquettes, note de recherche, tests croisés, documentation et démonstration. |

### Ordre de travail et points de passage

1. **Conception commune :** valider le périmètre, compléter la matrice des permissions, choisir les règles métier et approuver le modèle de données avant de développer les modules.
2. **Travail en parallèle :** Mikoja avance sur les comptes, les permissions et le tableau de bord ; mahayrahary-droid prend en charge les écrans métier et le modèle de données. Le binôme valide ensemble les règles de commande, les suppressions liées et les cas de test avant intégration.
3. **Intégration :** réunir les changements régulièrement, vérifier les droits côté serveur et tester ensemble les parcours complets. Chaque membre relit et teste le travail de l'autre.
4. **Finalisation commune :** terminer les recherches et les sources, mettre à jour le README, préparer la démonstration et s'assurer que chacun peut présenter toutes les parties.

- [x] Répartir les principaux chantiers entre les deux membres.
- [ ] Convenir de petites étapes de livraison avec l'autre membre.
- [ ] Faire relire et tester chaque fonctionnalité par le partenaire avant de la considérer terminée.
- [ ] Partager les décisions, blocages et éléments non résolus ; aucun chantier ne doit rester connu d'un seul membre.

## Niveau 1 — Socle

### Authentification et rôles — Mikoja (ETU 3923)

- [x] Inscription, connexion et déconnexion.
- [x] Stockage des mots de passe avec `password_hash()` et vérification avec `password_verify()`.
- [x] Prévoir les quatre rôles : visiteur, utilisateur, gestionnaire et administrateur.
- [x] Définir avec le binôme les droits des modules dans le tableau ci-dessous.
- [ ] Appliquer et tester les contrôles de permission côté serveur lorsque les routes des futurs modules existeront.
- [x] Permettre à l'administrateur de consulter et créer des comptes gestionnaires.
- [x] Permettre à l'administrateur de rechercher, créer et modifier les comptes utilisateurs ordinaires.
- [x] Exclure la réinitialisation du mot de passe du périmètre actuel.
- [x] Documenter l'inscription publique, la création des gestionnaires et la création du premier administrateur.
- [x] **Sécurité / intégration :** chaque compte `utilisateur` reçoit une fiche client unique liée au compte. Le nom et l'e-mail modifiés depuis le profil personnel sont synchronisés vers cette fiche. Le profil personnel (`/profile`) est distinct de la gestion des fiches clients (`/clients`), réservée aux gestionnaires et administrateurs ; un utilisateur n'accède pas à cette gestion, même pour sa fiche liée.

Inscription publique : elle crée uniquement un compte `utilisateur`. Le rôle est imposé côté serveur et ne peut pas être choisi dans le formulaire. L'administrateur peut créer des comptes gestionnaires et utilisateurs; les rôles sont fixés par le type d'opération et ne sont pas librement modifiables ensuite. Le seeder sert au développement local pour créer le premier administrateur; aucune procédure automatique de création en production n'est prévue.

| Écran ou action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Consulter l'accueil, se connecter ou s'inscrire | Oui | Oui | Oui | Oui |
| Consulter et modifier son profil personnel | Non | Oui | Oui | Oui |
| Après connexion | — | Accueil `/` (provisoire) | Tableau de bord | Tableau de bord |
| Consulter le catalogue et les trajets publiés | Oui | Oui | Oui | Oui |
| Gérer les catégories, services, véhicules, sièges et trajets | Non | Non | Oui | Oui |
| Consulter les fiches clients | Non | Non | Toutes | Toutes |
| Créer une fiche client | Non | Non | Oui | Oui |
| Modifier une fiche client | Non | Non | Toutes | Toutes |
| Désactiver ou supprimer une fiche client | Non | Non | Oui, selon les règles de conservation | Oui, selon les règles de conservation |
| Créer une réservation | Non | Pour soi-même | Pour un client | Pour un client |
| Consulter une réservation | Non | Les siennes | Toutes | Toutes |
| Modifier une ancienne réservation en attente | Non | Les siennes | Toutes | Toutes |
| Annuler une réservation impayée | Non | Non | Oui | Non |
| Annuler une réservation payée | Non | Non | Non | Non |
| Enregistrer un paiement intégral reçu en espèces | Non | Non | Oui | Oui |
| Consulter ou imprimer un reçu | Non | Les siens | Tous | Tous |
| Gérer les comptes utilisateurs et gestionnaires | Non | Non | Non | Oui |
| Modifier librement le rôle d'un compte existant | Non | Non | Non | Non |
| Consulter le tableau de bord | Non | Non | Vue opérationnelle | Vue globale |

En attendant la création de la page de recherche `/trajets`, un compte `utilisateur` est redirigé vers l'accueil `/` après connexion. Il n'a pas de tableau de bord et ne peut pas accéder à `/dashboard`.

Les trajets, véhicules, sièges et billets figurant dans la matrice sont des pistes métier futures, pas des fonctions du niveau 2 actuellement implémentées. Le binôme doit confirmer leur maintien dans le périmètre avant d'ajouter ces entités.

### Navigation et gestion des clients — mahayrahary-droid (ETU 4128)

- [x] Définir une route claire par écran et afficher une page 404 pour une adresse inconnue.
- [x] Créer la liste des clients avec pagination, tri, recherche et filtres.
- [x] Créer la fiche détaillée d'un client et afficher ses commandes liées.
- [x] Créer et modifier un client avec validation côté serveur et retours compréhensibles.
- [x] Archiver un client après confirmation ; le masquer des listes actives et conserver ses commandes liées.
- [x] Restaurer les fiches client archivées depuis la corbeille.
- [x] Prévoir les états chargement, erreur, liste vide et succès sur les écrans concernés.

## Niveau 2 — Application complète

### Catégories et produits/services — mahayrahary-droid (ETU 4128)

- [x] Ajouter les tables `categories` et `produits` au schéma SQLite avec clés étrangères et contraintes.
- [x] Choisir la capacité par départ plutôt qu'un stock générique; un produit correspond à un départ daté et un siège numéroté.
- [x] Modéliser chaque produit comme un départ daté avec un prix, une capacité et des places numérotées.
- [x] Créer les routes et écrans de liste, détail, création, modification et désactivation des catégories et voyages.
- [x] Appliquer les permissions côté serveur : consultation des départs disponibles et gestion du catalogue réservée aux gestionnaires et administrateurs.
- [x] Prévoir les états vides, erreurs, succès et chargement; valider les formulaires côté serveur et empêcher le double envoi.
- [x] Afficher les places restantes; exclure les sièges occupés et les départs passés du formulaire de réservation.

### Commandes et lignes — mahayrahary-droid (ETU 4128)

- [x] Ajouter les tables `commandes` et `lignes_commande` avec les clés étrangères et contraintes de quantité/prix.
- [x] Afficher les commandes et leurs lignes dans la fiche client avec une requête jointe (éviter le problème N+1).
- [x] Créer une réservation avec sélection de sièges pour un ou plusieurs départs.
- [x] Copier le prix du voyage dans `lignes_commande.prix_unitaire` à la réservation.
- [x] Calculer le total comme la somme de `quantite × prix_unitaire`; conserver le prix historique même si le tarif du voyage change.
- [x] Conserver les statuts historiques `en_attente`, `confirmee` et `annulee`; confirmer automatiquement les nouvelles réservations et appliquer les permissions d'annulation validées.
- [x] Créer les listes et détails de réservation avec recherche, tri, pagination et filtres.
- [x] Appliquer les permissions côté serveur : un utilisateur ordinaire ne peut consulter et modifier que ses propres réservations.
- [x] Une réservation en attente bloque immédiatement ses sièges; l'annulation les libère; une réservation confirmée ne peut pas être modifiée.
- [x] Empêcher toute double attribution d'un siège actif pour un même départ, y compris si deux réservations concurrentes ciblent ce siège.
- [x] Confirmer automatiquement les nouvelles réservations et calculer leur échéance à 48 heures ou au départ le plus proche.
- [x] Ajouter les paiements en espèces intégralement reçus, uniques par commande, avec agent, date et reçu imprimable.
- [x] Signaler les paiements en retard sans annuler automatiquement ni libérer les sièges.
- [x] Réserver l'annulation des commandes impayées au gestionnaire et interdire celle des commandes payées.
- [x] Préserver les commandes historiques sans paiement artificiel ni échéance inventée.
- [x] Interdire les tarifs nuls ou négatifs dans la validation serveur et dans SQLite.
- [x] Tester la migration répétée, les paiements en double, le montant intégral, le tarif historique, les échéances, les annulations et les opérations concurrentes sur SQLite.

### Fonctions transversales du niveau 2 — mahayrahary-droid et Mikoja

- [x] Terminer la liste clients avec recherche, tri serveur, filtres « avec/sans commandes », pagination et paramètres conservés dans l'URL.
- [x] Créer et modifier les clients avec validation serveur; afficher les erreurs, conserver la saisie et éviter le double envoi.
- [x] Confirmer l'archivage d'un client non lié; conserver ses commandes liées et empêcher l'archivage d'une fiche liée à un compte utilisateur.
- [x] Étendre recherche, tri, pagination et filtres aux catégories, voyages et réservations.
- [x] Tester avec SQLite la migration, les sièges en conflit, l'annulation/libération, le prix historique et les transitions de statut.
- [x] Archiver/restaurer un client et un voyage sans effacer les commandes, les lignes ni les sièges réservés.
- [x] Enregistrer les changements métier importants et les changements de statut dans le journal; ne jamais y écrire de mots de passe ou jetons.
- [x] Réserver la consultation du journal à l'administrateur et offrir une page de corbeille aux gestionnaires/administrateurs.
- [x] Effectuer un essai navigateur isolé de connexion, liste des voyages, réservation d'un siège, détail et page 404.
- [x] Effectuer les essais croisés des permissions, formulaires et parcours complets avec le binôme.
- [x] Implémenter la vérification de l'adresse e-mail (Step 2)

### Tableau de bord et profil — Mikoja (ETU 3923)

- [x] Afficher le nombre réel de clients enregistrés, calculé depuis la table `clients`.
- [x] Valider les indicateurs métier : réservations du jour, réservations en attente et valeur des réservations confirmées; ne pas présenter la valeur comme encaissée.
- [x] Implémenter les indicateurs et vérifier leur calcul dans les requêtes métier.
- [x] Implémenter un graphique des réservations par jour sur sept jours, avec valeurs textuelles pour l'accessibilité.
- [x] Permettre à chaque compte connecté de modifier son nom, son e-mail et son mot de passe depuis `/profile`.
- [x] Demander le mot de passe actuel pour les changements sensibles; ignorer tout champ de rôle envoyé par le formulaire.
- [x] Conserver un menu adapté aux rôles et des retours de chargement, succès, erreur et liste vide sur les écrans implémentés.
- [x] Documenter les recommandations d'accessibilité vérifiées pour le tableau de bord provisoire, le profil et la navigation; noter que les mesures exactes de contraste restent à consigner.

## Niveau 3 — Avancé (si le temps le permet)

- [x] **Ensemble :** ajouter une boîte de réception d'e-mails simulés locaux pour les événements de compte, réservation et paiement, avec contrôle des accès.
- [ ] **Mikoja (ETU 3923) :** réinitialiser le mot de passe par e-mail.
- [x] **Ensemble :** conserver un historique des changements importants (comptes, clients, catégories, voyages et réservations) dans `audit_logs`; journal consultable à `/admin/journal`.
- [x] **mahayrahary-droid (ETU 4128) :** ajouter une corbeille et une suppression logique pour les clients et les voyages; restauration disponible à `/corbeille`.
- [ ] **Mikoja (ETU 3923) :** ajouter un journal d'audit des actions sensibles.

## Données et base de données

- [x] **mahayrahary-droid (ETU 4128) :** proposer les attributs, types, clés et contraintes des entités imposées :
  `User`, `Customer`, `Category`, `Product`, `Order` et `OrderLine`.
- [ ] **Ensemble :** relire et valider le modèle de données proposé.
- [x] **mahayrahary-droid (ETU 4128) :** adapter les noms au domaine et modéliser les relations : un client passe plusieurs commandes ; une commande contient plusieurs lignes ; chaque ligne concerne un service/produit.
- [x] **Ensemble :** créer automatiquement une fiche liée à chaque compte de rôle `utilisateur` ; la fiche peut avoir un téléphone non renseigné à l'inscription.
- [x] **mahayrahary-droid (ETU 4128) :** produire le schéma relationnel et le script SQL de création à partir du modèle.
- [x] **mahayrahary-droid (ETU 4128) :** ajouter le seeder `database/seed.php`; **ensemble :** vérifier les données de démonstration sans données personnelles réelles.
- [x] **Ensemble :** vérifier les contraintes d'intégrité et le comportement lorsqu'une donnée métier est archivée; les références historiques restent liées et les sièges ne sont pas libérés par un archivage.

**Schéma actuel :** `utilisateurs`, `clients`, `categories`, `produits`, `commandes`, `lignes_commande`, `places_reservees` et `paiements`. Chaque produit est un départ programmé avec capacité et sièges numérotés. La migration attribue des places aux anciennes réservations en attente ou confirmées et fixe au minimum leur capacité déjà engagée; l'équipe doit vérifier la capacité réelle de ces départs migrés. Les paiements historiques ne sont pas inventés et les échéances inconnues restent vides. Les sièges des réservations annulées sont conservés comme historique inactif et peuvent être réattribués.

Les clients et les voyages ont un champ `deleted_at`. Leur archivage les retire des listes actives, des sélections et des nouveaux formulaires de réservation sans supprimer les commandes ni les lignes historiques. Une fiche client liée à un compte utilisateur ne peut pas être archivée; un voyage restauré reste désactivé jusqu'à sa réactivation explicite. La corbeille ne propose pas de suppression définitive. `audit_logs` enregistre les créations, changements, archivages/restaurations et transitions de réservation avec l'acteur, la date et des détails limités; le journal est réservé à l'administrateur et exclut les secrets.

## Recherche, conception et sources

Répondre à **chaque piste en 3 à 5 lignes** dans une note de recherche. Citer au moins une source fiable par réponse et justifier chaque choix technique. Toute valeur chiffrée doit être accompagnée de sa source.

- [ ] **Mikoja (ETU 3923) :** compléter la recherche sur authentification (mots de passe, session ou jeton) et autorisation. Sources : [OWASP Password Storage Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html), [documentation PHP sur les sessions](https://www.php.net/manual/fr/book.session.php), [OWASP Authorization Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html).
- [ ] **mahayrahary-droid (ETU 4128) :** documenter routes, 404, pagination, tri, filtres, N+1, sièges réservés et identifiant inexistant. Sources : [documentation Flight PHP](https://docs.flightphp.com/), [SQLite — SELECT et LIMIT](https://www.sqlite.org/lang_select.html), [MDN — codes de statut HTTP](https://developer.mozilla.org/fr/docs/Web/HTTP/Status).
- [ ] **mahayrahary-droid (ETU 4128) :** compléter la recherche sur validation des formulaires, double envoi, suppression et données liées. Sources : [MDN — validation des formulaires](https://developer.mozilla.org/fr/docs/Learn_web_development/Extensions/Forms/Form_validation), [SQLite — contraintes](https://www.sqlite.org/lang_createtable.html).
- [x] **Mikoja (ETU 3923) :** choisir un graphique en barres pour comparer les réservations quotidiennes. Source consultée : [Datawrapper Docs — bar chart](https://www.datawrapper.de/docs/how-to-create-a-bar-chart). Le README précise que la valeur confirmée est un montant commandé et non un encaissement.
- [ ] **Ensemble :** persona, parcours utilisateur, menu, tri par cartes, charte graphique, grille et typographie. Sources : [Nielsen Norman Group](https://www.nngroup.com/articles/), [Material Design — Layout](https://m3.material.io/foundations/layout/understanding-layout/overview).
- [x] **Ensemble :** accessibilité, contraste et taille des zones tactiles du tableau de bord provisoire, du profil et de la navigation partagée, avec recommandations sourcées. L'accessibilité du futur graphique reste à vérifier. Sources : [WCAG 2.2](https://www.w3.org/TR/WCAG22/), [WAI — Understanding WCAG](https://www.w3.org/WAI/WCAG22/Understanding/). Note et date de consultation dans le README.
- [ ] **Ensemble :** design system, états des composants, outils de maquette et tests avec peu d'utilisateurs. Sources : [Material Design](https://m3.material.io/), [Nielsen Norman Group — Usability Testing](https://www.nngroup.com/articles/usability-testing-101/).
- [ ] **Ensemble :** indiquer les sources effectivement consultées, la date de consultation et les questions qui restent ouvertes.

## Livrables et démonstration

- [ ] **Ensemble :** dépôt Git à jour avec un README d'installation et d'utilisation.
- [x] **mahayrahary-droid :** script SQL du schéma ; **ensemble :** seeder des comptes et données de démonstration et vérification avec `database/seed.php`.
- [ ] **Ensemble :** maquettes, application fonctionnelle correspondant au niveau annoncé et note de recherche sourcée.
- [ ] **Ensemble :** démonstration — s'inscrire, créer un client et une commande, filtrer une liste, tenter une action interdite, supprimer avec confirmation et consulter le tableau de bord.
- [ ] **Ensemble :** préparer les deux membres à présenter l'ensemble du projet et ses limites.

## Avancement constaté

- [x] Projet initialisé avec Flight PHP et SQLite.
- [x] Inscription, connexion, déconnexion, gestion des comptes et protections de rôles implémentées.
- [x] Profil personnel avec modification des coordonnées et mot de passe; tableau de bord provisoire avec compteur de clients.
- [x] Liste, fiche, création, modification et suppression confirmée des clients; liste avec recherche, tri, filtre et pagination.
- [x] Schéma et données de démonstration pour clients, catégories, produits, commandes et lignes.
- [x] Écrans de gestion des catégories et voyages; listes/détails/formulaires des réservations avec sièges numérotés.
- [x] Tableau de bord avec indicateurs de réservation et graphique journalier.
- [x] Corbeille récupérable des clients et voyages; historique de changements accessible aux administrateurs.
- [ ] Finaliser les essais navigateur, les maquettes, la note de recherche et la démonstration.

## Organisation Git et règles de travail

- [ ] **Ensemble :** convenir des branches et des fusions avant l'intégration ; garder `main` stable.
- [ ] **Chacun :** faire des commits réguliers, tester ses changements et demander une relecture avant la fusion.
- [ ] **Ensemble :** éviter les modifications simultanées d'un même fichier ; se coordonner en cas de conflit.
- [ ] Garder le code simple, lisible et cohérent avec Flight PHP et SQLite.
- [ ] Tester les fonctionnalités et les permissions après chaque changement concerné.
