# Todo — Parties restantes du TP Webservices (à répartir entre 2 personnes)

**Binôme :** ……………  (Membre 1 / ETU 1)  ·  ……………  (Membre 2 / ETU 2)
**Branche de travail :** `etape-1-webservice` (déjà créée) · **Tag de départ :** `v0` (déjà posé)

> Rappel de la règle d'or : le modèle (`CommandeModel`) est la seule couche qui parle à SQLite.
> Les routes, contrôleurs et présentateurs d'API ne contiennent jamais de SQL.
> Chaque partie terminée = un commit dédié avec le message indiqué dans `TP-Webservice-Versions.md`.

---

## Déjà fait (état actuel)

- [x] **Partie 0** : branche `etape-1-webservice` et tag `v0` créés.
- [x] **Partie 1** : `app/models/CommandeModel.php` créé (`lister`, `compter`, `trouver`, `creer`, `modifier`, `supprimer`).
- [x] **Partie 2** : `api/routes.php` (routes v1 lecture) et `api/v1/CommandeControllerV1.php` créés.
- [x] **Partie 3 (partiel)** : `api/Reponse.php` créé (`ok`, `erreur`), 404 JSON sur `GET /api/v1/commandes/@id`.
- [x] **Partie 4 (ébauche)** : POST / PUT / DELETE présents dans `api/routes.php`.
- [x] **Partie 7 (ébauche)** : routes `/api/v2` lecture basiques ajoutées.

### À corriger avant de continuer (convention d'équipe)

- [ ] Remplacer les closures de `api/routes.php` par des groupes `Flight::group('/api/v1', ...)` et `/api/v2` avec le format `[CommandeControllerV1::class, 'methode']` (format demandé pour tout le projet).
- [ ] Vérifier que `GET /api/v1/commandes` répond bien 200 + JSON (corriger le 500 constaté ; le serveur doit être lancé avec `php -S localhost:8000 public/index.php`).
- [ ] Ne pas dupliquer `CommandeControllerV1.php` et les closures : garder les contrôleurs comme seule logique d'API.

---

## Répartition proposée

| Membre | Périmètre principal | Fichiers produits |
|---|---|---|
| **Membre 1 (ETU 1)** | Parts 3, 4, 5, 6 — API v1 : erreurs JSON, écriture, validation partagée, exercice de classification | `api/routes.php`, `api/v1/CommandeControllerV1.php`, `api/Reponse.php`, `CommandeModel::valider()` |
| **Membre 2 (ETU 2)** | Parts 7, 8, 9, 10 — API v2, présentateurs, dépréciation, documentation, scripts de test | `api/v1/CommandePresenterV1.php`, `api/v2/*`, `api/DeprecationMiddleware.php`, `docs/API.md`, `tests/v1.sh`, `tests/v2.sh` |
| **Ensemble** | Partie 6 (relecture), non-régression v1, `Suivi-TP-Webservice.md`, démonstration, tag final | `webservice/Suivi-TP-Webservice.md` |

---

## Membre 1 — API v1 (Parts 3, 4, 5, 6)

### Étape A — Partie 3 : Codes HTTP et erreurs JSON
- [ ] Adapter `Flight::map('notFound', ...)` dans `public/index.php` : si l'URL commence par `/api`, répondre `Reponse::erreur('Route introuvable', 404)` en JSON ; sinon conserver la page 404 HTML.
- [ ] Vérifier que toutes les routes v1 utilisent `Reponse::ok()` / `Reponse::erreur()` (200, 400, 404).
- [ ] Prévoir un `405` JSON si un verbe non autorisé est appelé sur une route API (ou vérifier le comportement Flight).
- [ ] Preuve curl : `curl -i http://localhost:8000/api/v1/commandes/99999` et `curl -i http://localhost:8000/api/v1/inconnu` → 404 + JSON.
- [ ] Commit : `feat(api): réponses d'erreur JSON`

### Étape B — Partie 4 : POST, PUT, DELETE v1
- [ ] Finaliser `CommandeControllerV1::creer` : lire `Flight::request()->getBody()`, valider JSON, répondre `201` + en-tête `Location: /api/v1/commandes/{id}`.
- [ ] Finaliser `modifier` : vérifier l'existence avant modification (404 sinon), répondre `200` ou `400`.
- [ ] Finaliser `supprimer` : vérifier l'existence (404 sinon), répondre `204` **sans corps**.
- [ ] Convertir les routes en `Flight::group('/api/v1', ...)` + `[CommandeControllerV1::class, '...']`.
- [ ] Vérifier que les changements API apparaissent sur la page web `/commandes` (même modèle partagé).
- [ ] Preuves curl POST / PUT / DELETE dans le suivi.
- [ ] Commit : `feat(api): création, modification, suppression`

### Étape C — Partie 5 : Validation et format d'erreur v1
- [ ] Ajouter `CommandeModel::valider(array $data): array` (champs requis, statut autorisé, date `AAAA-MM-JJ`, etc. adaptés au schéma de l'application).
- [ ] Appeler `valider()` dans `POST` et `PUT` v1 ; en cas d'erreur → `400` avec `{ "erreur": "champ : message" }` (format v1 simple imposé).
- [ ] Appeler **la même méthode** dans le formulaire web des commandes.
- [ ] Preuve curl : `POST` avec données invalides → `400` + JSON.
- [ ] Commit : `feat(api): validation partagée`

### Étape D — Partie 6 : Exercice de classification
- [ ] Classer les 6 changements « compatible / cassant » avec justification dans `Suivi-TP-Webservice.md` section 3 (relecture croisée avec Membre 2).
- [ ] Répondre aux questions de réflexion de la Partie 2 dans le suivi.

---

## Membre 2 — API v2, dépréciation, documentation (Parts 7, 8, 9, 10)

### Étape E — Partie 7 : Version 2
- [ ] **Avant toute modification du modèle** : écrire `tests/v1.sh` (au moins 6 appels `curl` v1 : liste, un élément, 404, création, validation 400, suppression) et enregistrer les réponses de référence dans `/tmp/v1_*.json`.
- [ ] Créer `api/v1/CommandePresenterV1.php` (retourne les champs bruts) et l'appliquer dans `CommandeControllerV1` via `array_map` **sans changer la réponse v1**.
- [ ] Créer `api/v2/CommandePresenterV2.php` : enveloppe `data`/`meta`, `date_commande`, `montant` en objet `{valeur, devise: "MGA"}`, `id` en entier.
- [ ] Ajouter à `CommandeModel` les paramètres facultatifs `lister(?string $statut, ?int $limite, int $decalage)` et `compter(?string $statut)` (compatibles avec les appels existants).
- [ ] Créer `api/v2/CommandeControllerV2.php` : pagination `?page=&limite=`, filtre `?statut=`, enveloppe `{data, meta}`, 6 changements du cahier.
- [ ] Format d'erreur v2 : `{ "erreur": { "code": "VALIDATION", "message": "...", "champs": {...} } }`.
- [ ] Routes v2 dans `api/routes.php` via `Flight::group('/api/v2', ...)` + `[CommandeControllerV2::class, '...']`.
- [ ] Créer `tests/v2.sh` avec les appels de vérification v2.
- [ ] Relancer `tests/v1.sh` et comparer avec `diff` : **la v1 ne doit pas changer d'un octet** (hors en-têtes de dépréciation).
- [ ] Commit : `feat(api): version 2`

### Étape F — Partie 8 : Dépréciation de la v1
- [ ] Créer `api/DeprecationMiddleware.php` avec les en-têtes `Deprecation: true`, `Sunset: Wed, 30 Jun 2027 23:59:59 GMT`, `Link: </api/v2>; rel="successor-version"`.
- [ ] Appliquer le middleware uniquement au groupe `/api/v1` (3e argument de `Flight::group`).
- [ ] Vérifier que les en-têtes n'apparaissent pas sur `/api/v2`.
- [ ] Preuve curl des en-têtes dans le suivi.
- [ ] Commit : `feat(api): dépréciation de la v1`

### Étape G — Partie 9 : Documentation
- [ ] Rédiger `docs/API.md` : liste des routes v1/v2 (verbe, URL, description, codes), exemple `curl` + réponse par route, tableau des différences v1/v2, calendrier de dépréciation/retrait, conseil de migration (5 lignes max).

### Étape H — Partie 10 (facultatif, si le temps le permet)
- [ ] `GET /api` listant les versions et leur état (`stable`, `dépréciée`).
- [ ] En-tête `X-API-Version: 2` sur toutes les réponses.
- [ ] Négociation par `Accept`.
- [ ] Tests automatisés d'échec si un champ v1 change.
- [ ] `openapi.yaml` minimal.

---

## Ensemble — Validation, suivi et livrables

- [ ] Tester les parcours complets : v1 (Membre 2 teste le travail du Membre 1) et v2 (Membre 1 teste le travail du Membre 2).
- [ ] Rejouer `tests/v1.sh` après la v2 et remplir le tableau « Test de non-régression » du suivi.
- [ ] Remplir `webservice/Suivi-TP-Webservice.md` : avancement (statuts + commit), preuves `curl`, questions de réflexion, difficultés, usage de l'IA, répartition, bilan.
- [ ] Vérifier le critère « Aucun SQL dans les routes ni contrôleurs d'API ».
- [ ] Vérifier les codes HTTP : 200, 201, 204, 400, 404.
- [ ] Poser le tag final `v1.0-api` sur la branche `etape-1-webservice`.
- [ ] Préparer la démonstration : `GET /api/v1/commandes`, 404 JSON, POST/PUT/DELETE, `GET /api/v2/commandes?page=1&limite=5&statut=payee`, en-têtes de dépréciation.

---

## Ordre de passage conseillé

1. **Membre 1** : Étape A → B → C (l'API v1 complète et fiable).
2. **Membre 2** : Étape E en parallèle (écrit `tests/v1.sh` tôt, puis v2), sans modifier le comportement v1.
3. **Ensemble** : Étape F, non-régression, documentation et suivi.
4. **Ensemble** : Partie 10 si le temps le permet, puis tag `v1.0-api`.
