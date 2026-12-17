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
| 3 | Codes HTTP et erreurs JSON | Fait | | à committer |
| 4 | POST, PUT, DELETE | Fait | | à committer |
| 5 | Validation et format d'erreur v1 | Fait | | à committer |
| 6 | Pourquoi versionner (exercice) | Fait | | à committer |
| 7 | Version 2 | En cours | | |
| 8 | Dépréciation de la v1 | À faire | | |
| 9 | Documentation | À faire | | |
| 10 | Facultatif | À faire | | |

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

### Partie 7 — Liste v2 avec pagination et filtre

```
$ curl -s "http://localhost:8000/api/v2/commandes?page=1&limite=2&statut=confirmee"
{"data":[
  {"id":1,"client_id":1,"date_commande":"2026-12-08 07:53:40","date_limite_paiement":null,"statut":"confirmee","client_nom":"Client Démo 01","client_email":"client01.demo@example.test","paiement_id":null,"date_paiement":null},
  {"id":4,"client_id":26,"date_commande":"2026-12-08 07:53:40","date_limite_paiement":null,"statut":"confirmee","client_nom":"Utilisateur Démo","client_email":"utilisateur.demo@example.test","paiement_id":null,"date_paiement":null}
],"meta":{"page":1,"limite":2,"total":242}}
```

### Partie 8 — En-têtes de dépréciation sur la v1

```
(à compléter par le Membre 2 — middleware de dépréciation non encore ajouté)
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
| Liste | Oui | Vérifié par `curl` : `200` + tableau JSON identique |
| Un élément | Oui | Vérifié par `curl` : `200` + objet JSON brut |
| Élément inexistant (404) | Oui | Vérifié par `curl` : `404` + `{"erreur":"Commande introuvable"}` |
| Création | Oui | Vérifié par `curl` : `201` + `Location` + `{"id":...}` |
| Validation (400) | Oui | Vérifié par `curl` : `400` + `{"erreur":"client_id : obligatoire"}` |
| Suppression | Oui | Vérifié par `curl` : `204` sans corps, puis `404` |

---

## 6. Difficultés rencontrées

| Partie | Difficulté | Solution trouvée (ou question restée ouverte) |
|--------|------------|-----------------------------------------------|
| 2 | `GET /api/v1/commandes` renvoyait 500 puis 303 vers `/api/v1/login` | Le callback utilisait un nom de classe invalide (`api/v1/...`) et le serveur PHP intégré définissait `SCRIPT_NAME` sur l'URL demandée, décalant la base de Flight. Corrigé avec `CommandeControllerV1::class` chargé dans `index.php` et `$_SERVER['SCRIPT_NAME'] = '/index.php'` en mode `cli-server`. |
| 4–5 | Le cahier du TP utilise `client`, `montant`, `date_cmd`, alors que le schéma de l'application utilise `client_id`, `date_commande`, `date_limite_paiement` (montant calculé depuis les lignes) | Adaptation au schéma de l'application : CRUD sur `commande` et validation `Commande::valider()` partagée entre l'API et le formulaire web. |
| 7 | La v2 complète (présentateurs, erreurs détaillées, tests de non-régression scriptés, dépréciation) reste à terminer | En cours : le contrôleur v2 basique (pagination/filtre/enveloppe) existe ; le Membre 2 doit finaliser les présentateurs, le middleware de dépréciation, `docs/API.md`, `tests/v1.sh` et `tests/v2.sh`. |

---

## 7. Usage de l'IA

L'IA est autorisée. Notez chaque usage significatif.

| Partie | Outil utilisé | Demande formulée (résumé) | Réponse utilisée telle quelle, adaptée ou rejetée ? | Vérification faite (test, lecture, curl) |
|--------|---------------|---------------------------|------------------------------------------------------|-------------------------------------------|
| 1–6 | OpenCode (IA) | Mettre en place le modèle partagé, le contrôleur API v1, les erreurs JSON, le CRUD, la validation partagée et l'exercice de classification | Adaptée et relue | `php -l`, lecture des fichiers, tests `curl` (200/201/204/400/404/405), tests existants PHP |
| 2–3 | OpenCode (IA) | Diagnostiquer le 500 sur `GET /api/v1/commandes` | Adaptée après vérification | Test `curl` avant/après, lecture de `vendor/flightphp` pour comprendre le routage et `SCRIPT_NAME` |
| 4–5 | OpenCode (IA) | Adapter les payloads du TP au schéma SQLite de l'application et centraliser la validation dans `Commande::valider()` | Adaptée | `curl` POST/PUT/DELETE + validation web testée via `tests/seat_reservations.php`, `tests/new_features.php`, `tests/password_reset.php` |

Question : citez une proposition de l'IA que vous avez dû corriger, et expliquez l'erreur.

L'IA avait d'abord défini les routes avec le callback `['api/v1/CommandeControllerV1', 'lister']`. Le nom de classe contenait un chemin de fichier et n'existait pas comme classe PHP, ce qui provoquait une erreur 500. Elle a aussi proposé des closures dans `api/routes.php`, puis le serveur PHP intégré (`php -S ... public/index.php`) calculait une base d'URL erronée à cause de `SCRIPT_NAME`, provoquant un 303 vers `/api/v1/login`. Correction : utiliser `[CommandeControllerV1::class, 'lister']` avec la classe chargée dans `public/index.php`, et forcer `$_SERVER['SCRIPT_NAME'] = '/index.php'` lorsque `PHP_SAPI === 'cli-server'`.

---

## 8. Répartition du travail dans le binôme

| Membre | Parties principalement réalisées | Parties relues ou testées pour l'autre |
|--------|----------------------------------|----------------------------------------|
| Membre 1 — mahayrahary-droid (ETU004128) | Parties 0 à 6 : modèle partagé `Commande`, contrôleur API v1, réponses d'erreur JSON, POST/PUT/DELETE, validation partagée, exercice de la partie 6 | À compléter (relecture des parties 7–10 du Membre 2) |
| Membre 2 — Mikoja (ETU 3923) | Parties 7 à 10 : version 2 complète, présentateurs, dépréciation de la v1, documentation `docs/API.md`, `tests/v1.sh` et `tests/v2.sh` (en cours) | À compléter (relecture et tests des parties 1–6 du Membre 1) |

---

## 9. Bilan

**Trois notions retenues :**

1. Un webservice REST communique par les codes HTTP (`200`, `201`, `204`, `400`, `404`, `405`) et un format JSON stable, y compris pour les erreurs.
2. Le versionnement d'API distingue les changements compatibles (ajout de champ, paramètre facultatif) des changements cassants (renommage, changement de structure de réponse ou de code de statut).
3. Le modèle doit rester unique : les pages web et les contrôleurs d'API partagent `Commande`, seule la couche de sortie change selon la version.

**Une chose à améliorer dans votre API si vous aviez deux heures de plus :**

Finaliser la v2 avec des présentateurs dédiés par version, ajouter le middleware de dépréciation de la v1, et automatiser les tests de non-régression avec `tests/v1.sh` et `tests/v2.sh` (comparaison par `diff`) pour garantir que la v1 ne change pas.
