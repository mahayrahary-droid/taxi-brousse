# TO-DO LIST — TaxiBrousse Manager

**Technologies :** Flight PHP, PHP, SQLite, HTML, CSS et Bootstrap 5.

**Objectif :** Développer une application web complète de gestion d'une coopérative de taxi-brousse à Madagascar.

## 1. Organisation du travail

Le projet est divisé entre deux développeurs.

### Mikoja — Administration et finances

- [x] Initialiser et configurer Flight PHP.
- [x] Configurer la connexion à SQLite.
- [x] Créer le système de connexion et d'inscription.
- [x] Mettre en place les rôles et permissions :
  - [x] Administrateur
  - [x] Gestionnaire
  - [x] Utilisateur
  - [x] Visiteur
- [ ] Développer la gestion des utilisateurs.
- [ ] Développer le tableau de bord administrateur.
- [ ] Développer la gestion des paiements.
- [ ] Développer la gestion des dépenses.
- [ ] Développer les statistiques et rapports financiers.
- [ ] Tester les fonctionnalités administratives.

**Tables principales :**

- utilisateurs
- paiements
- depenses

### mahayrahary-doid — Transport et réservations

- [ ] Développer la gestion des véhicules.
- [ ] Développer la gestion des chauffeurs.
- [ ] Développer la gestion des destinations.
- [ ] Développer la gestion des trajets.
- [ ] Développer la gestion des départs et horaires.
- [ ] Développer la consultation publique des trajets.
- [ ] Développer le système de réservation.
- [ ] Développer le choix des places disponibles.
- [ ] Empêcher les doubles réservations.
- [ ] Développer la génération des billets.
- [ ] Ajouter l'impression des billets.
- [ ] Tester toutes les fonctionnalités de transport.

**Tables principales :**

- vehicules
- chauffeurs
- destinations
- trajets
- departs
- reservations
- billets

## 2. Travail commun

- [ ] Définir ensemble les besoins de l'application.
- [ ] Concevoir le modèle de la base de données.
- [ ] Définir les relations entre les tables.
- [ ] Définir les routes de l'application.
- [ ] Définir le design général.
- [ ] Intégrer les deux parties.
- [ ] Tester les interactions entre les modules.
- [ ] Corriger les erreurs.
- [ ] Préparer la documentation.
- [ ] Préparer la présentation du projet.

## 3. Interface et design

Créer une interface moderne, professionnelle et responsive.

Identité visuelle souhaitée :

- Vert émeraude.
- Anthracite.
- Blanc cassé.
- Touches orange pour les actions importantes.

Éléments à développer :

- [x] Sidebar de navigation.
- [x] Barre supérieure.
- [x] Tableau de bord avec cartes statistiques.
- [x] Tableaux avec recherche et filtres.
- [ ] Formulaires d'ajout et de modification (reportés aux modules CRUD).
- [x] Fenêtres de confirmation.
- [x] Notifications de succès et d'erreur.
- [x] Interface adaptée aux téléphones.

## 4. Sécurité et règles métier

- [ ] Utiliser password_hash() et password_verify().
- [ ] Utiliser des requêtes SQLite préparées.
- [ ] Protéger les pages selon les rôles.
- [ ] Vérifier les données côté serveur.
- [ ] Empêcher la réservation d'une place déjà occupée.
- [ ] Respecter la capacité maximale des véhicules.
- [ ] Associer chaque réservation à un départ.
- [ ] Vérifier les paiements avant de confirmer leur statut.
- [ ] Protéger les sessions utilisateurs.

## 5. Organisation Git

Branches :

- main : version stable.
- dev : intégration.
- admin : travail de la Mikoja.
- transport : travail de la mahayrahary-droid.

Règles :

- [ ] Chaque personne travaille sur sa propre branche.
- [ ] Faire des commits réguliers.
- [ ] Ne pas modifier les fichiers de l'autre sans coordination.
- [ ] Fusionner les branches dans dev.
- [ ] Tester avant chaque fusion dans main.

## 6. Consignes importantes pour le développement

1. Utiliser Flight PHP et SQLite, sans remplacer ces technologies.
2. Écrire du code simple, lisible et facile à comprendre.
3. Éviter les architectures trop complexes et les abstractions inutiles.
4. Ne pas multiplier inutilement les classes, fichiers et dossiers.
5. Ne pas développer toutes les fonctionnalités dans un seul fichier.
6. Réutiliser les composants d'interface lorsque c'est nécessaire.
7. Ne pas modifier une fonctionnalité déjà fonctionnelle sans raison.
8. Tester chaque fonctionnalité après son développement.
9. Ne pas inventer de fonctionnalités supplémentaires sans validation.
10. Expliquer les modifications importantes et les fichiers créés.

## 7. Ordre de réalisation

- [ ] Phase 1 : Initialisation et base de données.
- [ ] Phase 2 : Authentification et rôles.
- [x] Phase 3 : Interface générale et tableau de bord.
- [ ] Phase 4 : Gestion du transport.
- [ ] Phase 5 : Réservations et billetterie.
- [ ] Phase 6 : Paiements et finances.
- [ ] Phase 7 : Intégration et tests.
- [ ] Phase 8 : Documentation et finalisation.

