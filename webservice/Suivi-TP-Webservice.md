# Suivi — TP Webservices REST avec versions

**Binôme** : Membre 1 — mahayrahary-droid (ETU004128) · Membre 2 — Mikoja (ETU 3923)
**Classe / promotion** : L3
**Dépôt Git** : https://github.com/mahayrahary-droid/taxi-brousse.git

> Remplissez ce fichier au fil du TP, après chaque partie. Il sera récupéré en fin de séance.
> Statuts possibles : `À faire` · `En cours` · `Fait` · `Bloqué`

---

## 1. Avancement

| Partie | Intitulé | Statut | Temps passé (min) | Commit (hash court) |
|--------|----------|--------|-------------------|---------------------|
| 0 | Préparation | Fait | | `v0` (tag) |
| 1 | Isoler le modèle | Fait | | 32833d1 |
| 2 | Première route API v1 | Fait | | 32833d1 |
| 3 | Codes HTTP et erreurs JSON | Fait | | e8b38bb |
| 4 | POST, PUT, DELETE | Fait | | e8b38bb |
| 5 | Validation et format d'erreur v1 | Fait | | e8b38bb |
| 6 | Pourquoi versionner (exercice) | Fait | | e8b38bb |
| 7 | Version 2 | Fait | | 029c512 |
| 8 | Dépréciation de la v1 | Fait | | à committer |
| 9 | Documentation | Fait | | à committer |
| 10 | Facultatif | Fait | | à committer |

---

## 2. Preuves de fonctionnement

Collez, pour chaque partie terminée, la commande `curl` utilisée et les premières lignes de la réponse (code de statut compris).

### Partie 2 — `GET /api/v1/commandes`

```
$ curl -i http://localhost:8000/api/v1/commandes
HTTP/1.1 200 OK
Content-Type: application/json

[{"id":1,"client_id":1,"date_commande":"2026-12-08 07:53:40","date_limite_paiement":null,"statut":"confirmee",...}]
```

### Partie 3 — 404 JSON

```
$ curl -i http://localhost:8000/api/v1/commandes/999999
HTTP/1.1 404 Not Found
Content-Type: application/json

{"erreur":"Commande introuvable"}

$ curl -i http://localhost:8000/api/v1/inconnu
HTTP/1.1 404 Not Found
Content-Type: application/json

{"erreur":"Route introuvable"}

$ curl -i -X PATCH http://localhost:8000/api/v1/commandes
HTTP/1.1 405 Method Not Allowed
Content-Type: application/json

{"erreur":"Méthode non autorisée"}
```

### Partie 4 — POST / PUT / DELETE

```
$ curl -i -X POST http://localhost:8000/api/v1/commandes -H "Content-Type: application/json" -d '{"client_id":1,"date_commande":"2026-12-15","statut":"en_attente"}'
HTTP/1.1 201 Created
Location: /api/v1/commandes/489
{"id":489}

$ curl -i -X PUT http://localhost:8000/api/v1/commandes/489 -H "Content-Type: application/json" -d '{"statut":"confirmee"}'
HTTP/1.1 200 OK
{"id":489,"client_id":1,"date_commande":"2026-12-15 00:00:00","statut":"confirmee",...}

$ curl -i -X DELETE http://localhost:8000/api/v1/commandes/489
HTTP/1.1 204 No Content
(corps vide)

$ curl -i -X DELETE http://localhost:8000/api/v1/commandes/489
HTTP/1.1 404 Not Found
{"erreur":"Commande introuvable"}
```

### Partie 5 — Validation (400)

```
$ curl -i -X POST http://localhost:8000/api/v1/commandes -H "Content-Type: application/json" -d '{"client_id":"","statut":"faux"}'
HTTP/1.1 400 Bad Request
Content-Type: application/json

{"erreur":"client_id : obligatoire"}
```

### Partie 7 — Version 2 : pagination, filtre et montant en objet

Preuve obtenue sur une base SQLite de test isolée (données contrôlées, base réelle non modifiée) :

```
$ curl -s "http://localhost:8000/api/v2/commandes?page=1&limite=2&statut=confirmee"
{"data":[{"id":2,"client_id":2,"montant":{"valeur":30000,"devise":"MGA"},"statut":"confirmee","date_commande":"2026-01-16 11:30:00","date_limite_paiement":null,"client_nom":"Client Test V2 B","client_email":"client.b@example.test","paiement_id":null,"date_paiement":null}],"meta":{"page":1,"limite":2,"total":1}}

$ curl -s http://localhost:8000/api/v2/commandes/1
{"data":{"id":1,"client_id":1,"montant":{"valeur":25000,"devise":"MGA"},"statut":"en_attente","date_commande":"2026-01-15 10:00:00","date_limite_paiement":null,"client_nom":"Client Test V2 A","client_email":"client.a@example.test","paiement_id":null,"date_paiement":null}}
```

Validation v2 détaillée (`400`) :

```
$ curl -i -X POST http://localhost:8000/api/v2/commandes -H "Content-Type: application/json" -d '{"client_id":"","date_commande":"2026-13-99","statut":"faux"}'
HTTP/1.1 400 Bad Request
Content-Type: application/json

{"erreur":{"code":"VALIDATION","message":"Un ou plusieurs champs sont invalides.","champs":{"client_id":"obligatoire","date_commande":"date au format AAAA-MM-JJ attendue","statut":"valeur parmi en_attente, confirmee, annulee"}}}
```

### Partie 8 — En-têtes de dépréciation sur la v1

```
$ curl -i http://localhost:8000/api/v1/commandes
HTTP/1.1 200 OK
X-API-Version: 2
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2>; rel="successor-version"
Content-Type: application/json
```

Sur la v2, ces trois en-têtes de dépréciation sont absents :

```
$ curl -i http://localhost:8000/api/v2/commandes
HTTP/1.1 200 OK
X-API-Version: 2
Content-Type: application/json

{"data":[...],"meta":{"page":1,"limite":10,"total":3}}
```

Une version inexistante renvoie un `404` JSON :

```
$ curl -i http://localhost:8000/api/v9/commandes
HTTP/1.1 404 Not Found
X-API-Version: 2
Content-Type: application/json

{"erreur":"Route introuvable"}
```

### Partie 9 — Documentation

`docs/API.md` documente les routes v1 et v2, un exemple `curl` par route avec sa réponse, le tableau des différences v1/v2, le calendrier de dépréciation et un conseil de migration en 5 lignes. Une spécification OpenAPI minimale est fournie dans `openapi.yaml` (YAML validé, 6 chemins, 9 schémas).

### Partie 10 — Découverte, en-tête de version et négociation `Accept`

```
$ curl -i http://localhost:8000/api
HTTP/1.1 200 OK
X-API-Version: 2
Content-Type: application/json

{"versions":[{"version":"v1","url":"/api/v1","etat":"dépréciée","accept":"application/vnd.taxi-brousse.v1+json"},{"version":"v2","url":"/api/v2","etat":"stable","accept":"application/vnd.taxi-brousse.v2+json"}]}

$ curl -i "http://localhost:8000/api/commandes?page=1&limite=1" -H "Accept: application/vnd.taxi-brousse.v2+json"
HTTP/1.1 200 OK
X-API-Version: 2
Vary: Accept
Content-Type: application/json

{"data":[{"id":1,"client_id":1,"montant":{"valeur":25000,"devise":"MGA"},...}],"meta":{"page":1,"limite":1,"total":3}}

$ curl -i "http://localhost:8000/api/commandes?page=1&limite=1" -H "Accept: application/vnd.taxi-brousse.v1+json"
HTTP/1.1 200 OK
X-API-Version: 2
Vary: Accept
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2>; rel="successor-version"
Content-Type: application/json

[{"id":1,"client_id":1,...}]

$ curl -i "http://localhost:8000/api/commandes" -H "Accept: application/vnd.taxi-brousse.v9+json"
HTTP/1.1 406 Not Acceptable
Content-Type: application/json

{"erreur":{"code":"NEGOCIATION_IMPOSSIBLE","message":"Version demandée non prise en charge."}}
```

---

## 3. Exercice de la partie 6 : classement des changements

| # | Changement | Compatible ou cassant | Justification (1 phrase) |
|---|------------|-----------------------|--------------------------|
| 1 | Ajouter le champ `email` | Compatible | Les clients existants ignorent les champs supplémentaires dans un objet JSON. |
| 2 | Renommer `date_cmd` en `date_commande` | Cassant | Le champ attendu `date_cmd` disparaît, les clients qui le lisent ne le trouvent plus. |
| 3 | Passer `montant` à un objet `{valeur, devise}` | Cassant | Le type de `montant` change (entier vers objet), le décodage côté client est modifié. |
| 4 | Ajouter le paramètre facultatif `?statut=` | Compatible | Sans le paramètre, la réponse reste identique ; le filtre est optionnel. |
| 5 | Entourer la liste d'un objet `{ "data": [...] }` | Cassant | La structure racine change de tableau vers objet, les clients doivent lire `data`. |
| 6 | Renvoyer 404 au lieu d'une liste vide (200) | Cassant | Le code de statut et la sémantique changent ; les clients qui attendaient `200 + []` reçoivent une erreur. |

---

## 4. Questions de réflexion

**Partie 2 — Que renvoie l'API quand la table est vide ? Est-ce du JSON valide ?**

Quand la table `commandes` est vide, l'API renvoie `200` avec le corps `[]` et l'en-tête `Content-Type: application/json`. C'est du JSON valide (un tableau vide), donc le client peut parcourir la liste sans erreur.

**Partie 7 — Pourquoi n'est-il pas nécessaire de dupliquer le SQL entre la v1 et la v2 ?**

Les deux versions appellent les mêmes méthodes du modèle partagé `Commande` (`lister`, `compter`, `trouver`, etc.). Seuls les contrôleurs et présentateurs changent la forme de sortie JSON (enveloppe, noms de champs, montant, pagination, filtre, erreurs). Le SQL reste donc écrit une seule fois dans `app/models/Commande.php`.

**Partie 7 — Où modifier le code si une nouvelle règle de validation apparaît ? Combien de fichiers sont concernés ?**

Dans `Commande::valider()` (`app/models/Commande.php`), un seul fichier de modèle. Les contrôleurs API et le formulaire web appellent déjà cette méthode ; il n'y a en général rien à dupliquer dans les contrôleurs (au plus adapter le message affiché si nécessaire).

**Partie 7 — Quel changement du cahier aurait pu être ajouté à la v1 sans la casser ? Pourquoi ne l'a-t-on pas fait ?**

Ajouter le paramètre facultatif `?statut=` (ou un champ supplémentaire comme `email`) est compatible : sans paramètre, la réponse v1 reste identique. On ne l'a pas fait pour garder la v1 figée comme référence de non-régression et concentrer les évolutions dans la v2, selon la règle du versionnement.

---

## 5. Test de non-régression de la v1

| Appel testé | Réponse identique avant/après la v2 ? (oui/non) | Si non, correction apportée |
|-------------|-----------------------------------------------|-----------------------------|
| Liste | Oui | Corps, code `200` et champs identiques ; seuls les en-têtes `X-API-Version`, `Deprecation`, `Sunset` et `Link` sont ajoutés. Comparaison automatique `diff` avec `/tmp/v1_liste.json` et contrat `jq` des champs/types. |
| Un élément | Oui | Corps `200` identique, champs et types inchangés (`diff` + contrat `jq`). |
| Élément inexistant (404) | Oui | `404` + `{"erreur":"Commande introuvable"}` identique (`diff`). |
| Création | Oui | `201` + `Location: /api/v1/commandes/{id}` + `{"id":...}` identique (`diff`). |
| Validation (400) | Oui | `400` + `{"erreur":"client_id : obligatoire"}` identique (`diff`). |
| Suppression | Oui | `204` sans corps puis `404` identique (`diff`). |

`tests/v1.sh` échoue si le corps d'une réponse diffère de la référence ou si un nom/type de champ v1 change ; il vérifie aussi les en-têtes de dépréciation sur la v1 uniquement.

---

## 6. Difficultés rencontrées

| Partie | Difficulté | Solution trouvée (ou question restée ouverte) |
|--------|------------|-----------------------------------------------|
| 2 | `GET /api/v1/commandes` renvoyait 500 puis 303 vers `/api/v1/login` | Le callback utilisait un nom de classe invalide (`api/v1/...`) et le serveur PHP intégré définissait `SCRIPT_NAME` sur l'URL demandée, décalant la base de Flight. Corrigé avec `CommandeControllerV1::class` chargé dans `index.php` et `$_SERVER['SCRIPT_NAME'] = '/index.php'` en mode `cli-server`. |
| 4–5 | Le cahier du TP utilise `client`, `montant`, `date_cmd`, alors que le schéma de l'application utilise `client_id`, `date_commande`, `date_limite_paiement` (montant calculé depuis les lignes) | Adaptation au schéma de l'application : CRUD sur `commande` et validation `Commande::valider()` partagée entre l'API et le formulaire web. |
| 7 | Le cahier générique utilise `client`/`montant`/`date_cmd`, alors que le schéma réel utilise `client_id`/`client_nom`/`date_commande` et calcule le montant depuis `lignes_commande` | Adaptation au schéma réel : v2 expose `date_commande` et `montant` en `{valeur, devise:"MGA"}` calculé côté modèle ; `date_cmd` est accepté comme alias d'entrée. |
| 7 | Garantir que la v2 ne change pas la v1 et que les tests ne touchent pas la base réelle | Présentateurs séparés v1/v2, scripts `tests/v1.sh` et `tests/v2.sh` travaillant sur une copie temporaire et une base SQLite fraîche ; comparaison `diff` avec `/tmp/v1_*.json` et contrat `jq` des champs. |
| 8 | Appliquer les en-têtes uniquement au groupe v1 sans les envoyer en v2 | Middleware `DeprecationMiddleware` passé en 3e argument de `Flight::group('/api/v1', ..., [new DeprecationMiddleware()])` ; vérifié par tests sur v1 et absence sur v2. |
| 10 | Négocier la version par `Accept` sans casser les URLs versionnées | Routes non versionnées `/api/commandes` avec un répartiteur qui lit `Accept` (`application/vnd.taxi-brousse.v1+json` ou `.v2+json`), v2 par défaut, `406` pour une version inconnue ; les en-têtes de dépréciation sont appliqués quand la v1 est choisie. |
| 9–10 | Aucun outil Swagger UI local ni dépendance de validation OpenAPI | `openapi.yaml` minimal validé syntaxiquement avec PyYAML (6 chemins, 9 schémas) ; documentation lisible directement dans `docs/API.md`. |

---

## 7. Usage de l'IA

L'IA est autorisée. Notez chaque usage significatif.

| Partie | Outil utilisé | Demande formulée (résumé) | Réponse utilisée telle quelle, adaptée ou rejetée ? | Vérification faite (test, lecture, curl) |
|--------|---------------|---------------------------|------------------------------------------------------|-------------------------------------------|
| 1–6 | OpenCode (IA) | Mettre en place le modèle partagé, le contrôleur API v1, les erreurs JSON, le CRUD, la validation partagée et l'exercice de classification | Adaptée et relue | `php -l`, lecture des fichiers, tests `curl` (200/201/204/400/404/405), tests existants PHP |
| 2–3 | OpenCode (IA) | Diagnostiquer le 500 sur `GET /api/v1/commandes` | Adaptée après vérification | Test `curl` avant/après, lecture de `vendor/flightphp` pour comprendre le routage et `SCRIPT_NAME` |
| 4–5 | OpenCode (IA) | Adapter les payloads du TP au schéma SQLite de l'application et centraliser la validation dans `Commande::valider()` | Adaptée | `curl` POST/PUT/DELETE + validation web testée via `tests/seat_reservations.php`, `tests/new_features.php`, `tests/password_reset.php` |
| 7–10 | OpenCode (IA) | Implémenter les présentateurs v1/v2, le contrôleur v2, les tests `v1.sh`/`v2.sh`, le middleware de dépréciation, la documentation `docs/API.md`, `GET /api`, la négociation `Accept` et `openapi.yaml` | Adaptée et relue | `tests/v1.sh` (diff + contrat de champs), `tests/v2.sh`, `php -l`, tests PHP existants, `git diff --check`, vérification YAML OpenAPI |

Question : citez une proposition de l'IA que vous avez dû corriger, et expliquez l'erreur.

L'IA avait d'abord défini les routes avec le callback `['api/v1/CommandeControllerV1', 'lister']`. Le nom de classe contenait un chemin de fichier et n'existait pas comme classe PHP, ce qui provoquait une erreur 500. Elle a aussi proposé des closures dans `api/routes.php`, puis le serveur PHP intégré (`php -S ... public/index.php`) calculait une base d'URL erronée à cause de `SCRIPT_NAME`, provoquant un 303 vers `/api/v1/login`. Correction : utiliser `[CommandeControllerV1::class, 'lister']` avec la classe chargée dans `public/index.php`, et forcer `$_SERVER['SCRIPT_NAME'] = '/index.php'` lorsque `PHP_SAPI === 'cli-server'`.

---

## 8. Répartition du travail dans le binôme

| Membre | Parties principalement réalisées | Parties relues ou testées pour l'autre |
|--------|----------------------------------|----------------------------------------|
| Membre 1 — mahayrahary-droid (ETU004128) | Parties 0 à 6 : modèle partagé `Commande`, contrôleur API v1, réponses d'erreur JSON, POST/PUT/DELETE, validation partagée, exercice de la partie 6 | Relecture et test des parties 7–10 du Membre 2 à compléter |
| Membre 2 — Mikoja (ETU 3923) | Parties 7 à 10 : version 2 complète, présentateurs, dépréciation de la v1, documentation `docs/API.md`, `tests/v1.sh` et `tests/v2.sh`, `openapi.yaml` | Test de la v1 du Membre 1 avec `tests/v1.sh` et `curl` (pagination, erreurs, CRUD) |

---

## 9. Bilan

**Trois notions retenues :**

1. Un webservice REST communique par les codes HTTP (`200`, `201`, `204`, `400`, `404`, `405`) et un format JSON stable, y compris pour les erreurs.
2. Le versionnement d'API distingue les changements compatibles (ajout de champ, paramètre facultatif) des changements cassants (renommage, changement de structure de réponse ou de code de statut) et annonce la dépréciation par des en-têtes (`Deprecation`, `Sunset`, `Link`) avant le retrait.
3. Le modèle doit rester unique : les pages web et les contrôleurs d'API partagent `Commande`, seule la couche de sortie change selon la version.

**Une chose à améliorer dans votre API si vous aviez deux heures de plus :**

Relire et tester la v2 en binôme, créer les commits dédiés des parties 8 à 10 (actuellement non commitées), poser le tag final `v1.0-api` et ajouter une page Swagger UI locale qui charge `openapi.yaml`.

---

## 10. Scénario de démonstration

Commandes à enchaîner sur une base de démonstration (adapter `statut` aux valeurs réelles de l'application : `en_attente`, `confirmee`, `annulee`) :

1. `curl -i http://localhost:8000/api/v1/commandes` : liste v1 + en-têtes `Deprecation`, `Sunset`, `Link` et `X-API-Version: 2`.
2. `curl -i http://localhost:8000/api/v1/commandes/999999` : `404` JSON v1.
3. `curl -i -X POST http://localhost:8000/api/v1/commandes -H "Content-Type: application/json" -d '{"client_id":1,"date_commande":"2026-02-01","statut":"en_attente"}'` : `201` + `Location`.
4. `curl -i -X PUT http://localhost:8000/api/v1/commandes/{id} -H "Content-Type: application/json" -d '{"statut":"confirmee"}'` puis `curl -i -X DELETE http://localhost:8000/api/v1/commandes/{id}` : `200` puis `204`.
5. `curl -i "http://localhost:8000/api/v2/commandes?page=1&limite=5&statut=confirmee"` : enveloppe `data`/`meta`, `montant` en objet `{valeur, devise:"MGA"}`, sans en-têtes de dépréciation.
6. `curl -i http://localhost:8000/api` : découverte des versions (`v1` dépréciée, `v2` stable).
7. `curl -i http://localhost:8000/api/commandes -H "Accept: application/vnd.taxi-brousse.v2+json"` puis avec `.v1+json` : négociation par `Accept`.
8. `curl -i http://localhost:8000/api/v9/commandes` : `404` JSON.
