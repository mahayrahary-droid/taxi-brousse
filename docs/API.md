# API Taxi Brousse — documentation

API REST JSON de gestion des commandes de taxi-brousse.
Base locale : `http://localhost:8000`.

Toutes les réponses sont en JSON (`Content-Type: application/json`) et portent l'en-tête `X-API-Version: 2`.

- **v1** : dépréciée, conservée pour les clients existants.
- **v2** : version stable recommandée.
- **Négociation `Accept`** : les routes non versionnées `/api/commandes` choisissent la version demandée (`application/vnd.taxi-brousse.v1+json` ou `application/vnd.taxi-brousse.v2+json`, v2 par défaut).

Statuts métier valides : `en_attente`, `confirmee`, `annulee`.

---

## 1. Découverte : `GET /api`

Liste les versions disponibles et leur état.

| Verbe | Adresse | Description | Codes |
|---|---|---|---|
| GET | `/api` | Versions disponibles et leur état | `200` |

```bash
curl -i http://localhost:8000/api
```

```json
{
  "versions": [
    {
      "version": "v1",
      "url": "/api/v1",
      "etat": "dépréciée",
      "accept": "application/vnd.taxi-brousse.v1+json"
    },
    {
      "version": "v2",
      "url": "/api/v2",
      "etat": "stable",
      "accept": "application/vnd.taxi-brousse.v2+json"
    }
  ]
}
```

---

## 2. Version 1 (dépréciée)

Toutes les réponses v1 incluent les en-têtes de dépréciation :

```text
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2>; rel="successor-version"
```

### Routes v1

| Verbe | Adresse | Description | Codes |
|---|---|---|---|
| GET | `/api/v1/commandes` | Liste brute des commandes | `200` |
| GET | `/api/v1/commandes/{id}` | Consultation d'une commande | `200`, `404` |
| POST | `/api/v1/commandes` | Création d'une commande | `201`, `400` |
| PUT | `/api/v1/commandes/{id}` | Modification partielle ou complète | `200`, `400`, `404` |
| DELETE | `/api/v1/commandes/{id}` | Suppression d'une commande | `204`, `404` |

Un verbe non autorisé sur une route API renvoie `405` avec `{"erreur":"Méthode non autorisée"}`.

### `GET /api/v1/commandes` — 200

```bash
curl -i http://localhost:8000/api/v1/commandes
```

```json
[
  {
    "id": 1,
    "client_id": 1,
    "date_commande": "2026-01-15 10:00:00",
    "date_limite_paiement": null,
    "statut": "en_attente",
    "client_nom": "Client Test V2 A",
    "client_email": "client.a@example.test",
    "paiement_id": null,
    "date_paiement": null
  }
]
```

Les champs `id` et `client_id` sont les valeurs brutes du modèle ; aucun champ n'est ajouté ni renommé en v1.

### `GET /api/v1/commandes/{id}` — 200 / 404

```bash
curl -i http://localhost:8000/api/v1/commandes/1
```

```json
{
  "id": 1,
  "client_id": 1,
  "date_commande": "2026-01-15 10:00:00",
  "date_limite_paiement": null,
  "statut": "en_attente",
  "client_nom": "Client Test V2 A",
  "client_email": "client.a@example.test",
  "paiement_id": null,
  "date_paiement": null
}
```

Commande inexistante :

```bash
curl -i http://localhost:8000/api/v1/commandes/999999
```

```text
HTTP/1.1 404 Not Found
Content-Type: application/json

{"erreur":"Commande introuvable"}
```

### `POST /api/v1/commandes` — 201 / 400

```bash
curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H "Content-Type: application/json" \
  -d '{"client_id":1,"date_commande":"2026-02-01","statut":"en_attente"}'
```

```text
HTTP/1.1 201 Created
Location: /api/v1/commandes/2
Content-Type: application/json

{"id":2}
```

Validation invalide :

```bash
curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H "Content-Type: application/json" \
  -d '{"client_id":"","statut":"faux"}'
```

```text
HTTP/1.1 400 Bad Request
Content-Type: application/json

{"erreur":"client_id : obligatoire"}
```

Le format d'erreur v1 reste une chaîne simple `{"erreur":"champ : message"}`.

### `PUT /api/v1/commandes/{id}` — 200 / 400 / 404

```bash
curl -i -X PUT http://localhost:8000/api/v1/commandes/2 \
  -H "Content-Type: application/json" \
  -d '{"statut":"confirmee","date_commande":"2026-02-02"}'
```

```json
{
  "id": 2,
  "client_id": 1,
  "date_commande": "2026-02-02 00:00:00",
  "date_limite_paiement": null,
  "statut": "confirmee",
  "client_nom": "Client Test V2 A",
  "client_email": "client.a@example.test",
  "paiement_id": null,
  "date_paiement": null
}
```

### `DELETE /api/v1/commandes/{id}` — 204 / 404

```bash
curl -i -X DELETE http://localhost:8000/api/v1/commandes/2
```

```text
HTTP/1.1 204 No Content
(corps vide)
```

---

## 3. Version 2 (stable)

### Routes v2

| Verbe | Adresse | Description | Codes |
|---|---|---|---|
| GET | `/api/v2/commandes` | Liste paginée et filtrable (`?page=`, `?limite=`, `?statut=`) | `200`, `400` |
| GET | `/api/v2/commandes/{id}` | Consultation d'une commande | `200`, `404` |
| POST | `/api/v2/commandes` | Création d'une commande | `201`, `400` |
| PUT | `/api/v2/commandes/{id}` | Modification d'une commande | `200`, `400`, `404` |
| DELETE | `/api/v2/commandes/{id}` | Suppression d'une commande | `204`, `404`, `409` |

Paramètres de liste :

- `page` : entier positif, défaut `1` ;
- `limite` : entier de `1` à `100`, défaut `10` ;
- `statut` : filtre facultatif (`en_attente`, `confirmee`, `annulee`).

### `GET /api/v2/commandes` — 200 / 400

```bash
curl -i "http://localhost:8000/api/v2/commandes?page=1&limite=2&statut=confirmee"
```

```json
{
  "data": [
    {
      "id": 2,
      "client_id": 2,
      "montant": { "valeur": 30000, "devise": "MGA" },
      "statut": "confirmee",
      "date_commande": "2026-01-16 11:30:00",
      "date_limite_paiement": null,
      "client_nom": "Client Test V2 B",
      "client_email": "client.b@example.test",
      "paiement_id": null,
      "date_paiement": null
    }
  ],
  "meta": { "page": 1, "limite": 2, "total": 1 }
}
```

Pagination invalide (`page=0&limite=101`) :

```json
{
  "erreur": {
    "code": "VALIDATION",
    "message": "Un ou plusieurs champs sont invalides.",
    "champs": {
      "page": "entier positif attendu",
      "limite": "valeur maximale 100 attendue"
    }
  }
}
```

### `GET /api/v2/commandes/{id}` — 200 / 404

```bash
curl -i http://localhost:8000/api/v2/commandes/1
```

```json
{
  "data": {
    "id": 1,
    "client_id": 1,
    "montant": { "valeur": 25000, "devise": "MGA" },
    "statut": "en_attente",
    "date_commande": "2026-01-15 10:00:00",
    "date_limite_paiement": null,
    "client_nom": "Client Test V2 A",
    "client_email": "client.a@example.test",
    "paiement_id": null,
    "date_paiement": null
  }
}
```

Commande inexistante :

```json
{
  "erreur": {
    "code": "INTROUVABLE",
    "message": "Commande introuvable"
  }
}
```

### `POST /api/v2/commandes` — 201 / 400

`date_cmd` est accepté comme alias d'entrée de `date_commande`. `montant` est calculé par le serveur depuis les lignes de commande et ne doit pas être envoyé.

```bash
curl -i -X POST http://localhost:8000/api/v2/commandes \
  -H "Content-Type: application/json" \
  -d '{"client_id":1,"date_cmd":"2026-02-01","statut":"en_attente"}'
```

```text
HTTP/1.1 201 Created
Location: /api/v2/commandes/4
Content-Type: application/json

{
  "data": {
    "id": 4,
    "client_id": 1,
    "montant": { "valeur": 0, "devise": "MGA" },
    "statut": "en_attente",
    "date_commande": "2026-02-01 00:00:00",
    "date_limite_paiement": null,
    "client_nom": "Client Test V2 A",
    "client_email": "client.a@example.test",
    "paiement_id": null,
    "date_paiement": null
  }
}
```

Validation invalide :

```bash
curl -i -X POST http://localhost:8000/api/v2/commandes \
  -H "Content-Type: application/json" \
  -d '{"client_id":"","date_commande":"2026-13-99","statut":"faux"}'
```

```json
{
  "erreur": {
    "code": "VALIDATION",
    "message": "Un ou plusieurs champs sont invalides.",
    "champs": {
      "client_id": "obligatoire",
      "date_commande": "date au format AAAA-MM-JJ attendue",
      "statut": "valeur parmi en_attente, confirmee, annulee"
    }
  }
}
```

### `PUT /api/v2/commandes/{id}` — 200 / 400 / 404

```bash
curl -i -X PUT http://localhost:8000/api/v2/commandes/4 \
  -H "Content-Type: application/json" \
  -d '{"statut":"confirmee","date_commande":"2026-02-02"}'
```

```json
{
  "data": {
    "id": 4,
    "client_id": 1,
    "montant": { "valeur": 0, "devise": "MGA" },
    "statut": "confirmee",
    "date_commande": "2026-02-02 00:00:00",
    "date_limite_paiement": null,
    "client_nom": "Client Test V2 A",
    "client_email": "client.a@example.test",
    "paiement_id": null,
    "date_paiement": null
  }
}
```

### `DELETE /api/v2/commandes/{id}` — 204 / 404 / 409

```bash
curl -i -X DELETE http://localhost:8000/api/v2/commandes/4
```

```text
HTTP/1.1 204 No Content
(corps vide)
```

Codes d'erreur v2 : `VALIDATION` (`400`), `INTROUVABLE` (`404`), `METHODE_NON_AUTORISEE` (`405`), `CONFLIT` (`409`), `ERREUR_SERVEUR` (`500`), `NEGOCIATION_IMPOSSIBLE` (`406`).

---

## 4. Négociation par en-tête `Accept`

Les routes `/api/commandes` (même CRUD que ci-dessus) choisissent la version d'après `Accept`. Sans type `application/vnd.taxi-brousse.*+json`, la version stable v2 est utilisée.

| En-tête `Accept` | Version servie |
|---|---|
| `application/vnd.taxi-brousse.v2+json` | v2 (sans en-têtes de dépréciation) |
| `application/vnd.taxi-brousse.v1+json` | v1 (avec en-têtes de dépréciation) |
| `application/json`, `*/*` ou absent | v2 par défaut |
| `application/vnd.taxi-brousse.v9+json` | `406` `NEGOCIATION_IMPOSSIBLE` |

```bash
curl -i "http://localhost:8000/api/commandes?page=1&limite=1" \
  -H "Accept: application/vnd.taxi-brousse.v2+json"
```

```text
HTTP/1.1 200 OK
X-API-Version: 2
Vary: Accept
Content-Type: application/json

{"data":[...],"meta":{"page":1,"limite":1,"total":3}}
```

```bash
curl -i "http://localhost:8000/api/commandes?page=1&limite=1" \
  -H "Accept: application/vnd.taxi-brousse.v1+json"
```

```text
HTTP/1.1 200 OK
X-API-Version: 2
Vary: Accept
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2>; rel="successor-version"
Content-Type: application/json

[{"id":1,"client_id":1,...}]
```

Version demandée inconnue :

```text
HTTP/1.1 406 Not Acceptable

{"erreur":{"code":"NEGOCIATION_IMPOSSIBLE","message":"Version demandée non prise en charge."}}
```

---

## 5. Différences entre v1 et v2

| # | Changement | v1 | v2 |
|---|---|---|---|
| 1 | Enveloppe de la réponse | Tableau ou objet brut | `{ "data": [...], "meta": {...} }` (liste) ou `{ "data": {...} }` (élément) |
| 2 | Nom du champ date | `date_commande` (schéma réel de l'application) | `date_commande` conservé ; `date_cmd` accepté en alias d'entrée |
| 3 | Forme du montant | Absent du JSON brut | `{ "valeur": 25000, "devise": "MGA" }`, calculé depuis `lignes_commande` |
| 4 | Pagination | Aucune | `?page=1&limite=10` + `meta.page`, `meta.limite`, `meta.total` |
| 5 | Filtre | Aucun | `?statut=en_attente` (ou `confirmee`, `annulee`) |
| 6 | Format d'erreur | `{ "erreur": "..." }` | `{ "erreur": { "code": "...", "message": "...", "champs": {...} } }` |

Autres précisions : `id`, `client_id` et `paiement_id` sont typés en entiers (ou `null`) en v2 ; les en-têtes `Deprecation`, `Sunset` et `Link` ne sont envoyés que sur la v1.

---

## 6. Calendrier de dépréciation

| Étape | Date |
|---|---|
| Dépréciation de la v1 (`Deprecation: true`) | 17 décembre 2026 |
| Date de retrait prévue (`Sunset`) | 30 juin 2027 à 23:59:59 GMT |

La v1 restera fonctionnelle jusqu'à la date de retrait annoncée.

---

## 7. Conseil de migration v1 → v2

1. Remplacez `/api/v1` par `/api/v2` (ou utilisez `Accept: application/vnd.taxi-brousse.v2+json` sur `/api/commandes`).
2. Lisez les listes dans `data` et la pagination dans `meta`.
3. Utilisez `montant.valeur` et `montant.devise` au lieu d'un montant scalaire.
4. Adaptez vos erreurs à `erreur.code`, `erreur.message` et `erreur.champs`.
5. Migrez avant le 30 juin 2027 : la v1 est dépréciée et sera retirée à cette date.
