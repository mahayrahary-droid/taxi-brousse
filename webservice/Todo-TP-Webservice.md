# Todo — Parties restantes du TP Webservices (à répartir entre 2 personnes)

**Binôme :** **Membre 1 (ETU004128)** · …………… (Membre 2 / ETU 2)
**Branche de travail :** `etape-1-webservice` (déjà créée) · **Tag de départ :** `v0` (déjà posé)

> Rappel de la règle d'or : le modèle existant (`Commande`) est la seule couche qui parle à SQLite.
> Les routes, contrôleurs et présentateurs d'API ne contiennent jamais de SQL.
> Chaque partie terminée = un commit dédié avec le message indiqué dans `TP-Webservice-Versions.md`.
> Pour le Membre 1, la structure retenue est : **même modèle que l'application web (`Commande`) + un contrôleur API dédié (`CommandeControllerV1`)**.

---

## Déjà fait (état actuel)

- [x] **Partie 0** : branche `etape-1-webservice` et tag `v0` créés.
- [x] **Partie 1** : modèle partagé `app/models/Commande.php` (méthodes `lister`, `compter`, `trouver`, `creer`, `modifier`, `supprimer`, `valider`).
- [x] **Partie 2** : `api/routes.php` (groupe `/api/v1`) et `api/v1/CommandeControllerV1.php` créés (même modèle `Commande`, contrôleur API dédié).
- [x] **Partie 3** : `api/Reponse.php` créé (`ok`, `erreur`), 404 JSON (route/ressource) et 405 JSON pour `/api`.
- [x] **Partie 4** : POST / PUT / DELETE v1 dans `CommandeControllerV1` (201 + `Location`, 200, 204 sans corps, 404).
- [x] **Partie 5** : validation partagée `Commande::valider()` appelée par l'API v1 et par le formulaire web, format d'erreur v1 `{ "erreur": "champ : message" }`.
- [x] **Partie 6** : exercice de classification rempli dans `Suivi-TP-Webservice.md` section 3.
- [x] **Partie 7 (ébauche)** : contrôleur `/api/v2` basique ajouté (`api/v2/CommandeControllerV2.php`), à compléter par le Membre 2.

### Corrections de structure effectuées (Membre 1)

- [x] `api/routes.php` utilise des groupes `Flight::group('/api/v1', ...)` et `/api/v2` avec le format `[CommandeControllerV1::class, 'methode']`.
- [x] `GET /api/v1/commandes` répond 200 + JSON (cause du 500 : format de callback et `SCRIPT_NAME` du serveur PHP intégré).
- [x] Pas de duplication : `app/models/CommandeModel.php` supprimé ; l'API et les pages web appellent le même modèle `Commande`.

---

## Répartition proposée

| Membre | Périmètre principal | Fichiers produits |
|---|---|---|
| **Membre 1 (ETU004128)** | Parts 3, 4, 5, 6 — API v1 : erreurs JSON, écriture, validation partagée, exercice de classification | `api/routes.php`, `api/v1/CommandeControllerV1.php`, `api/Reponse.php`, `Commande::valider()` |
| **Membre 2 (ETU 2)** | Parts 7, 8, 9, 10 — API v2, présentateurs, dépréciation, documentation, scripts de test | `api/v1/CommandePresenterV1.php`, `api/v2/*`, `api/DeprecationMiddleware.php`, `docs/API.md`, `tests/v1.sh`, `tests/v2.sh` |
| **Ensemble** | Partie 6 (relecture), non-régression v1, `Suivi-TP-Webservice.md`, démonstration, tag final | `webservice/Suivi-TP-Webservice.md` |

---

## Membre 1 — API v1 (Parts 3, 4, 5, 6)

### Étape A — Partie 3 : Codes HTTP et erreurs JSON
- [x] Adapter `Flight::map('notFound', ...)` dans `public/index.php` : si l'URL commence par `/api`, répondre `Reponse::erreur('Route introuvable', 404)` en JSON ; sinon conserver la page 404 HTML.
- [x] Vérifier que toutes les routes v1 utilisent `Reponse::ok()` / `Reponse::erreur()` (200, 400, 404).
- [x] Prévoir un `405` JSON si un verbe non autorisé est appelé sur une route API (`Flight::map('methodNotFound', ...)`).
- [x] Preuve curl : `curl -i http://localhost:8000/api/v1/commandes/99999` et `curl -i http://localhost:8000/api/v1/inconnu` → 404 + JSON.
- [ ] Commit : `feat(api): réponses d'erreur JSON`

### Étape B — Partie 4 : POST, PUT, DELETE v1
- [x] Finaliser `CommandeControllerV1::creer` : lire `Flight::request()->getBody()`, valider JSON, répondre `201` + en-tête `Location: /api/v1/commandes/{id}`.
- [x] Finaliser `modifier` : vérifier l'existence avant modification (404 sinon), répondre `200` ou `400`.
- [x] Finaliser `supprimer` : vérifier l'existence (404 sinon), répondre `204` **sans corps**.
- [x] Convertir les routes en `Flight::group('/api/v1', ...)` + `[CommandeControllerV1::class, '...']`.
- [x] Vérifier que les changements API apparaissent sur la page web `/commandes` (même modèle partagé).
- [x] Preuves curl POST / PUT / DELETE dans le suivi.
- [ ] Commit : `feat(api): création, modification, suppression`

### Étape C — Partie 5 : Validation et format d'erreur v1
- [x] Ajouter `Commande::valider(array $data): array` (champs requis, statut autorisé, date `AAAA-MM-JJ` ou `AAAA-MM-JJ HH:MM:SS`, etc. adaptés au schéma de l'application).
- [x] Appeler `valider()` dans `POST` et `PUT` v1 ; en cas d'erreur → `400` avec `{ "erreur": "champ : message" }` (format v1 simple imposé).
- [x] Appeler **la même méthode** dans le formulaire web des commandes.
- [x] Preuve curl : `POST` avec données invalides → `400` + JSON.
- [ ] Commit : `feat(api): validation partagée`

### Étape D — Partie 6 : Exercice de classification
- [x] Classer les 6 changements « compatible / cassant » avec justification dans `Suivi-TP-Webservice.md` section 3 (relecture croisée avec Membre 2).
- [x] Répondre aux questions de réflexion de la Partie 2 dans le suivi.

---

## Membre 2 — API v2, dépréciation, documentation (Parts 7, 8, 9, 10)

### Étape E — Partie 7 : Version 2
- [x] **Avant toute modification du modèle** : écrire `tests/v1.sh` (au moins 6 appels `curl` v1 : liste, un élément, 404, création, validation 400, suppression) et enregistrer les réponses de référence dans `/tmp/v1_*.json`.
- [x] Créer `api/v1/CommandePresenterV1.php` (retourne les champs bruts) et l'appliquer dans `CommandeControllerV1` via `array_map` **sans changer la réponse v1**.
- [x] Créer `api/v2/CommandePresenterV2.php` : enveloppe `data`/`meta`, `date_commande`, `montant` en objet `{valeur, devise: "MGA"}`, `id` en entier.
- [x] Ajouter à `Commande` les paramètres facultatifs `lister(?string $statut, ?int $limite, int $decalage)` et `compter(?string $statut)` (déjà présents de façon compatible ; vérifier/ajuster).
- [x] Créer/compléter `api/v2/CommandeControllerV2.php` : pagination `?page=&limite=`, filtre `?statut=`, enveloppe `{data, meta}`, 6 changements du cahier.
- [x] Format d'erreur v2 : `{ "erreur": { "code": "VALIDATION", "message": "...", "champs": {...} } }`.
- [x] Routes v2 dans `api/routes.php` via `Flight::group('/api/v2', ...)` + `[CommandeControllerV2::class, '...']`.
- [x] Créer `tests/v2.sh` avec les appels de vérification v2.
- [x] Relancer `tests/v1.sh` et comparer avec `diff` : **la v1 ne doit pas changer d'un octet** (hors en-têtes de dépréciation).
- [x] Commit : `feat(api): version 2`

### Étape F — Partie 8 : Dépréciation de la v1
- [x] Créer `api/DeprecationMiddleware.php` avec les en-têtes `Deprecation: true`, `Sunset: Wed, 30 Jun 2027 23:59:59 GMT`, `Link: </api/v2>; rel="successor-version"`.
- [x] Appliquer le middleware uniquement au groupe `/api/v1` (3e argument de `Flight::group`).
- [x] Vérifier que les en-têtes n'apparaissent pas sur `/api/v2`.
- [x] Preuve curl des en-têtes dans le suivi.
- [ ] Commit : `feat(api): dépréciation de la v1`

### Étape G — Partie 9 : Documentation
- [x] Rédiger `docs/API.md` : liste des routes v1/v2 (verbe, URL, description, codes), exemple `curl` + réponse par route, tableau des différences v1/v2, calendrier de dépréciation/retrait, conseil de migration (5 lignes max).

### Étape H — Partie 10 (facultatif, si le temps le permet)
- [x] `GET /api` listant les versions et leur état (`stable`, `dépréciée`).
- [x] En-tête `X-API-Version: 2` sur toutes les réponses.
- [x] Négociation par `Accept`.
- [x] Tests automatisés d'échec si un champ v1 change (comparaison `diff` + contrat `jq` dans `tests/v1.sh`).
- [x] `openapi.yaml` minimal.

---

## Ensemble — Validation, suivi et livrables

- [ ] Tester les parcours complets : v1 (Membre 2 teste le travail du Membre 1) et v2 (Membre 1 teste le travail du Membre 2).
- [x] Rejouer `tests/v1.sh` après la v2 et remplir le tableau « Test de non-régression » du suivi.
- [x] Remplir `webservice/Suivi-TP-Webservice.md` : avancement (statuts + commit), preuves `curl`, questions de réflexion, difficultés, usage de l'IA, répartition, bilan.
- [x] Vérifier le critère « Aucun SQL dans les routes ni contrôleurs d'API ».
- [x] Vérifier les codes HTTP : 200, 201, 204, 400, 404.
- [ ] Poser le tag final `v1.0-api` sur la branche `etape-1-webservice`.
- [x] Préparer la démonstration : `GET /api/v1/commandes`, 404 JSON, POST/PUT/DELETE, `GET /api/v2/commandes?page=1&limite=5&statut=payee` (adapté à `statut=confirmee` selon le schéma réel), en-têtes de dépréciation (scénario détaillé dans le suivi, section 10).

---

## Ordre de passage conseillé

1. **Membre 1** : Étape A → B → C (l'API v1 complète et fiable).
2. **Membre 2** : Étape E en parallèle (écrit `tests/v1.sh` tôt, puis v2), sans modifier le comportement v1.
3. **Ensemble** : Étape F, non-régression, documentation et suivi.
4. **Ensemble** : Partie 10 si le temps le permet, puis tag `v1.0-api`.
