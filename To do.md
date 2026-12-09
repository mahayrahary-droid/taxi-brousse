# Todo — TaxiBrousse Manager

**Projet en binôme · ITUniversity · Décembre 2026**

## Contexte et choix du binôme

- [x] Retenir le taxi-brousse comme contexte métier.
- [ ] Valider ensemble le périmètre : gestion des clients, des services de transport et des commandes/réservations.
- [ ] Justifier les choix d'outils et de bibliothèques dans la note de recherche.
- [ ] Signaler dans la documentation les décisions encore ouvertes et les fonctionnalités non réalisées.

**Socle technique retenu :** Flight PHP, PHP, SQLite, HTML, CSS et Bootstrap 5.3.3. Le projet est déjà initialisé avec Flight et SQLite.

## Organisation du binôme

Les noms ci-dessous reprennent ceux utilisés dans la répartition initiale du projet.

| Responsable | Chantier principal | Tâches du todo |
|---|---|---|
| **Mikoja** | Comptes, sécurité et pilotage | Authentification et rôles ; profil ; tableau de bord ; préparation du schéma SQL et des données de démonstration après validation commune. |
| **mahayrahary-droid** | Fonctionnalités métier | Routes et pages ; gestion des clients, catégories, services et commandes ; recherche, filtres, pagination et détails. |
| **Ensemble** | Conception, intégration et rendu | Périmètre, matrice des permissions, validation du modèle de données, maquettes, note de recherche, tests croisés, documentation et démonstration. |

### Ordre de travail et points de passage

1. **Conception commune :** valider le périmètre, compléter la matrice des permissions, choisir les règles métier et approuver le modèle de données avant de développer les modules.
2. **Travail en parallèle :** Mikoja avance sur les comptes et le tableau de bord ; mahayrahary-droid développe les écrans métier en s'appuyant sur le modèle validé. Mikoja prépare le schéma et le jeu de données convenus.
3. **Intégration :** réunir les changements régulièrement, vérifier les droits côté serveur et tester ensemble les parcours complets. Chaque membre relit et teste le travail de l'autre.
4. **Finalisation commune :** terminer les recherches et les sources, mettre à jour le README, préparer la démonstration et s'assurer que chacun peut présenter toutes les parties.

- [ ] Se répartir les tâches et convenir de petites étapes de livraison avec l'autre membre.
- [ ] Faire relire et tester chaque fonctionnalité par le partenaire avant de la considérer terminée.
- [ ] Partager les décisions, blocages et éléments non résolus ; aucun chantier ne doit rester connu d'un seul membre.

## Niveau 1 — Socle

### Authentification et rôles — Mikoja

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
| Modifier une réservation confirmée | Non | Non | Annuler et recréer | Annuler et recréer |
| Annuler une réservation | Non | Non | Oui | Oui |
| Consulter ou imprimer un billet | Non | Ses billets | Tous | Tous |
| Gérer les comptes utilisateurs et gestionnaires | Non | Non | Non | Oui |
| Modifier librement le rôle d'un compte existant | Non | Non | Non | Non |
| Consulter le tableau de bord | Non | Non | Vue opérationnelle | Vue globale |

En attendant la création de la page de recherche `/trajets`, un compte `utilisateur` est redirigé vers l'accueil `/` après connexion. Il n'a pas de tableau de bord et ne peut pas accéder à `/dashboard`.

### Navigation et gestion des clients — mahayrahary-droid

- [x] Définir une route claire par écran et afficher une page 404 pour une adresse inconnue.
- [x] Créer la liste des clients avec pagination, tri, recherche et filtres.
- [x] Créer la fiche détaillée d'un client et afficher ses commandes liées.
- [x] Créer et modifier un client avec validation côté serveur et retours compréhensibles.
- [x] Supprimer un client après confirmation ; conserver les commandes et mettre `commandes.client_id` à `NULL`.
- [x] Prévoir les états chargement, erreur, liste vide et succès sur les écrans concernés.

## Niveau 2 — Application complète

### Services et commandes — mahayrahary-droid

- [ ] Gérer les catégories et les services de transport (liste, détail, création, modification et suppression).
- [ ] Gérer les commandes/réservations et leurs lignes, reliées à un client et à un ou plusieurs services.
- [x] Afficher les commandes et leurs lignes dans la fiche client en évitant les requêtes répétées de type N+1.
- [ ] Ajouter pagination, tri, recherche et filtres utiles aux listes de clients, services et commandes.
- [ ] Valider les formulaires côté serveur, éviter les doubles soumissions et afficher les erreurs sans détails techniques.
- [ ] Demander confirmation avant une suppression et définir le comportement des données liées.

### Tableau de bord et profil — Mikoja ; interface — ensemble

- [x] Afficher le nombre réel de clients enregistrés, calculé depuis la table `clients`.
- [ ] Ajouter les indicateurs validés de trajets, réservations, billets, places disponibles et véhicules actifs après la création des tables et règles métier correspondantes.
- [ ] Définir la règle d'encaissement avec le binôme, puis afficher les recettes du jour, du mois et d'une période choisie depuis les paiements réellement encaissés.
- [ ] Ajouter le graphique validé du nombre de réservations par jour sur les sept derniers jours, après la création du module de réservation.
- [x] Permettre à l'utilisateur de modifier son profil et son mot de passe.
- [x] Demander une vérification supplémentaire pour les changements sensibles.
- [x] Conserver un menu adapté aux rôles et les états visuels de chargement, vide, erreur et succès sur les écrans traités.
- [x] Vérifier l'accessibilité des contrastes, textes et zones tactiles du tableau de bord provisoire, du profil et de la navigation partagée.

## Niveau 3 — Avancé (si le temps le permet)

- [ ] **Mikoja :** réinitialiser le mot de passe par e-mail.
- [ ] **Ensemble :** conserver un historique des changements importants.
- [ ] **mahayrahary-droid :** ajouter une corbeille ou une suppression logique aux données métier.
- [ ] **Mikoja :** ajouter un journal d'audit des actions sensibles.

## Données et base de données

- [x] **Mikoja :** proposer les attributs, types, clés et contraintes des entités imposées :
  `User`, `Customer`, `Category`, `Product`, `Order` et `OrderLine`.
- [ ] **Ensemble :** relire et valider le modèle de données proposé.
- [x] **Mikoja :** adapter les noms au domaine et modéliser les relations : un client passe plusieurs commandes ; une commande contient plusieurs lignes ; chaque ligne concerne un service/produit.
- [x] **Ensemble :** créer automatiquement une fiche liée à chaque compte de rôle `utilisateur` ; la fiche peut avoir un téléphone non renseigné à l'inscription.
- [x] **Mikoja :** produire le schéma relationnel et le script SQL de création à partir du modèle approuvé.
- [x] **Mikoja :** ajouter un jeu de données de démonstration sans données personnelles réelles.
- [ ] **Ensemble :** vérifier les contraintes d'intégrité et le comportement lorsqu'une donnée liée est supprimée.

**Schéma actuel :** `utilisateurs`, `clients`, `categories`, `produits`, `commandes` et `lignes_commande`. Chaque compte de rôle `utilisateur` possède une fiche unique non supprimable tant que le compte existe. Les fiches sans compte peuvent être supprimées ; leurs commandes restent conservées avec un `client_id` à `NULL`.

## Recherche, conception et sources

Répondre à **chaque piste en 3 à 5 lignes** dans une note de recherche. Citer au moins une source fiable par réponse et justifier chaque choix technique. Toute valeur chiffrée doit être accompagnée de sa source.

- [ ] **Mikoja :** authentification (mots de passe, session ou jeton) et autorisation. Sources : [OWASP Password Storage Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html), [documentation PHP sur les sessions](https://www.php.net/manual/fr/book.session.php), [OWASP Authorization Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html).
- [ ] **mahayrahary-droid :** routes, pages introuvables, pagination, tri, filtres, problème N+1 et identifiant inexistant. Sources : [documentation Flight PHP](https://docs.flightphp.com/), [SQLite — SELECT et LIMIT](https://www.sqlite.org/lang_select.html), [MDN — codes de statut HTTP](https://developer.mozilla.org/fr/docs/Web/HTTP/Status).
- [ ] **mahayrahary-droid :** validation des formulaires, double envoi, suppression et données liées. Sources : [MDN — validation des formulaires](https://developer.mozilla.org/fr/docs/Learn_web_development/Extensions/Forms/Form_validation), [SQLite — contraintes](https://www.sqlite.org/lang_createtable.html).
- [ ] **Mikoja :** rechercher et justifier un graphique adapté aux réservations par jour. Source consultée : [Datawrapper Docs — bar chart](https://www.datawrapper.de/docs/how-to-create-a-bar-chart). Note initiale et date de consultation dans le README ; choix final à confirmer lors de l'implémentation.
- [ ] **Ensemble :** persona, parcours utilisateur, menu, tri par cartes, charte graphique, grille et typographie. Sources : [Nielsen Norman Group](https://www.nngroup.com/articles/), [Material Design — Layout](https://m3.material.io/foundations/layout/understanding-layout/overview).
- [x] **Ensemble :** accessibilité, contraste et taille des zones tactiles du tableau de bord provisoire, du profil et de la navigation partagée, avec recommandations sourcées. L'accessibilité du futur graphique reste à vérifier. Sources : [WCAG 2.2](https://www.w3.org/TR/WCAG22/), [WAI — Understanding WCAG](https://www.w3.org/WAI/WCAG22/Understanding/). Note et date de consultation dans le README.
- [ ] **Ensemble :** design system, états des composants, outils de maquette et tests avec peu d'utilisateurs. Sources : [Material Design](https://m3.material.io/), [Nielsen Norman Group — Usability Testing](https://www.nngroup.com/articles/usability-testing-101/).
- [ ] **Ensemble :** indiquer les sources effectivement consultées, la date de consultation et les questions qui restent ouvertes.

## Livrables et démonstration

- [ ] **Ensemble :** dépôt Git à jour avec un README d'installation et d'utilisation.
- [x] **Mikoja :** script SQL du schéma ; **ensemble :** seeder des comptes et données de démonstration et vérification.
- [ ] **Ensemble :** maquettes, application fonctionnelle correspondant au niveau annoncé et note de recherche sourcée.
- [ ] **Ensemble :** démonstration — s'inscrire, créer un client et une commande, filtrer une liste, tenter une action interdite, supprimer avec confirmation et consulter le tableau de bord.
- [ ] **Ensemble :** préparer les deux membres à présenter l'ensemble du projet et ses limites.

## Avancement constaté

- [x] Projet initialisé avec Flight PHP et SQLite.
- [x] Inscription, connexion, déconnexion et base des rôles implémentées.
- [x] Première version du tableau de bord et de l'interface créée.
- [x] Liste et fiche client avec commandes liées, recherche, tri, filtres et pagination.
- [ ] Formulaires CRUD des clients, catégories, services et commandes.
- [ ] Maquettes, note de recherche et démonstration complète.

## Organisation Git et règles de travail

- [ ] **Ensemble :** convenir des branches et des fusions avant l'intégration ; garder `main` stable.
- [ ] **Chacun :** faire des commits réguliers, tester ses changements et demander une relecture avant la fusion.
- [ ] **Ensemble :** éviter les modifications simultanées d'un même fichier ; se coordonner en cas de conflit.
- [ ] Garder le code simple, lisible et cohérent avec Flight PHP et SQLite.
- [ ] Tester les fonctionnalités et les permissions après chaque changement concerné.
