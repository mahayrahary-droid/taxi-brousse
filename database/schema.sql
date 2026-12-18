CREATE TABLE IF NOT EXISTS utilisateurs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE COLLATE NOCASE,
    mot_de_passe TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'utilisateur'
        CHECK (role IN ('administrateur', 'gestionnaire', 'utilisateur')),
    email_verified_at TEXT,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS email_verification_tokens (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER NOT NULL,
    token TEXT NOT NULL UNIQUE COLLATE NOCASE,
    expires_at TEXT NOT NULL,
    used_at TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_email_verification_tokens_token
    ON email_verification_tokens(token);

CREATE INDEX IF NOT EXISTS idx_email_verification_tokens_utilisateur
    ON email_verification_tokens(utilisateur_id, expires_at DESC);

CREATE TABLE IF NOT EXISTS user_preferences (
    utilisateur_id INTEGER PRIMARY KEY,
    langue TEXT NOT NULL DEFAULT 'fr'
        CHECK (langue IN ('fr', 'mg')),
    notifications INTEGER NOT NULL DEFAULT 1
        CHECK (notifications IN (0, 1)),
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS clients (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    telephone TEXT,
    email TEXT,
    adresse TEXT,
    utilisateur_id INTEGER,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TEXT,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE RESTRICT
);

CREATE INDEX IF NOT EXISTS idx_clients_nom ON clients(nom COLLATE NOCASE);
CREATE UNIQUE INDEX IF NOT EXISTS idx_clients_utilisateur
    ON clients(utilisateur_id);
CREATE INDEX IF NOT EXISTS idx_clients_email ON clients(email COLLATE NOCASE);

CREATE TABLE IF NOT EXISTS categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE COLLATE NOCASE
);

CREATE TABLE IF NOT EXISTS produits (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    categorie_id INTEGER NOT NULL,
    nom TEXT NOT NULL,
    description TEXT,
    prix INTEGER NOT NULL CHECK (prix > 0),
    date_depart TEXT NOT NULL DEFAULT '',
    places_totales INTEGER NOT NULL DEFAULT 0 CHECK (places_totales >= 0),
    actif INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1)),
    deleted_at TEXT,
    FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS commandes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    client_id INTEGER,
    date_commande TEXT NOT NULL,
    date_limite_paiement TEXT,
    statut TEXT NOT NULL DEFAULT 'confirmee'
        CHECK (statut IN ('en_attente', 'confirmee', 'annulee')),
    idempotency_token TEXT,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS lignes_commande (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    commande_id INTEGER NOT NULL,
    produit_id INTEGER NOT NULL,
    quantite INTEGER NOT NULL CHECK (quantite > 0),
    prix_unitaire INTEGER NOT NULL CHECK (prix_unitaire >= 0),
    FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE CASCADE,
    FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS places_reservees (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ligne_commande_id INTEGER NOT NULL,
    produit_id INTEGER NOT NULL,
    numero_place INTEGER NOT NULL CHECK (numero_place > 0),
    active INTEGER NOT NULL DEFAULT 1 CHECK (active IN (0, 1)),
    FOREIGN KEY (ligne_commande_id, produit_id)
        REFERENCES lignes_commande(id, produit_id) ON DELETE CASCADE,
    FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS audit_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    actor_user_id INTEGER,
    action TEXT NOT NULL,
    entity_type TEXT NOT NULL,
    entity_id INTEGER,
    details TEXT NOT NULL DEFAULT '{}',
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (actor_user_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_commandes_client_date
    ON commandes(client_id, date_commande DESC);
CREATE UNIQUE INDEX IF NOT EXISTS idx_commandes_idempotency
    ON commandes(idempotency_token)
    WHERE idempotency_token IS NOT NULL;
CREATE INDEX IF NOT EXISTS idx_audit_logs_created
    ON audit_logs(created_at DESC, id DESC);
CREATE INDEX IF NOT EXISTS idx_lignes_commande_commande
    ON lignes_commande(commande_id);
CREATE UNIQUE INDEX IF NOT EXISTS idx_lignes_commande_id_produit
    ON lignes_commande(id, produit_id);
CREATE UNIQUE INDEX IF NOT EXISTS idx_places_reservees_actives
    ON places_reservees(produit_id, numero_place)
    WHERE active = 1;
CREATE INDEX IF NOT EXISTS idx_places_reservees_ligne
    ON places_reservees(ligne_commande_id);

CREATE TABLE IF NOT EXISTS paiements (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    commande_id INTEGER NOT NULL UNIQUE,
    montant INTEGER NOT NULL CHECK (montant > 0),
    mode TEXT NOT NULL DEFAULT 'especes' CHECK (mode = 'especes'),
    date_paiement TEXT NOT NULL,
    enregistre_par INTEGER NOT NULL,
    FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE RESTRICT,
    FOREIGN KEY (enregistre_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS emails (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER NOT NULL,
    destinataire_email TEXT NOT NULL,
    sujet TEXT NOT NULL,
    contenu TEXT NOT NULL,
    type TEXT NOT NULL CHECK (type IN (
        'compte_creation', 'compte_modification', 'mot_de_passe',
        'reservation_confirmation', 'reservation_annulation',
        'paiement_enregistre', 'paiement_retard'
    )),
    date_creation TEXT NOT NULL,
    lu INTEGER NOT NULL DEFAULT 0 CHECK (lu IN (0, 1)),
    -- Référence de déduplication; ne bloque pas les opérations métier sur les commandes.
    commande_id INTEGER,
    CHECK ((type = 'paiement_retard' AND commande_id IS NOT NULL)
        OR (type <> 'paiement_retard' AND commande_id IS NULL)),
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_emails_utilisateur_date
    ON emails(utilisateur_id, date_creation DESC, id DESC);
CREATE INDEX IF NOT EXISTS idx_emails_utilisateur_lu
    ON emails(utilisateur_id, lu);
CREATE INDEX IF NOT EXISTS idx_emails_type_date
    ON emails(type, date_creation DESC);
CREATE UNIQUE INDEX IF NOT EXISTS idx_emails_retard_commande_utilisateur_unique
    ON emails(commande_id, utilisateur_id) WHERE type = 'paiement_retard';

CREATE TABLE IF NOT EXISTS password_resets (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER,
    email TEXT NOT NULL COLLATE NOCASE,
    token_hash TEXT UNIQUE,
    email_id INTEGER,
    date_creation TEXT NOT NULL,
    date_expiration TEXT,
    date_utilisation TEXT,
    requested_ip TEXT,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL,
    FOREIGN KEY (email_id) REFERENCES emails(id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_password_resets_token
    ON password_resets(token_hash);
CREATE INDEX IF NOT EXISTS idx_password_resets_email
    ON password_resets(email COLLATE NOCASE, date_creation DESC);
CREATE INDEX IF NOT EXISTS idx_password_resets_ip
    ON password_resets(requested_ip, date_creation DESC);
CREATE INDEX IF NOT EXISTS idx_password_resets_utilisateur_date
    ON password_resets(utilisateur_id, date_creation DESC);
CREATE INDEX IF NOT EXISTS idx_password_resets_expiration
    ON password_resets(date_expiration);

CREATE TRIGGER IF NOT EXISTS trg_paiement_montant_integral
BEFORE INSERT ON paiements
WHEN NEW.montant <> (
    SELECT COALESCE(SUM(quantite * prix_unitaire), 0)
    FROM lignes_commande WHERE commande_id = NEW.commande_id
)
BEGIN
    SELECT RAISE(ABORT, 'Le paiement doit couvrir le montant intégral de la commande.');
END;

CREATE TRIGGER IF NOT EXISTS trg_paiement_commande_non_annulee
BEFORE INSERT ON paiements
WHEN (SELECT statut FROM commandes WHERE id = NEW.commande_id) = 'annulee'
BEGIN
    SELECT RAISE(ABORT, 'Une commande annulée ne peut pas être payée.');
END;

CREATE TRIGGER IF NOT EXISTS trg_paiement_agent_autorise
BEFORE INSERT ON paiements
WHEN (SELECT role FROM utilisateurs WHERE id = NEW.enregistre_par)
     NOT IN ('administrateur', 'gestionnaire')
BEGIN
    SELECT RAISE(ABORT, 'Seul le personnel autorisé peut enregistrer un paiement.');
END;

CREATE TRIGGER IF NOT EXISTS trg_paiement_date_locale
BEFORE INSERT ON paiements
WHEN strftime('%Y-%m-%d %H:%M:%S', NEW.date_paiement) IS NOT NEW.date_paiement
BEGIN
    SELECT RAISE(ABORT, 'La date du paiement doit utiliser le format local YYYY-MM-DD HH:MM:SS.');
END;

CREATE TRIGGER IF NOT EXISTS trg_paiement_immutable_update
BEFORE UPDATE ON paiements
BEGIN
    SELECT RAISE(ABORT, 'Un paiement enregistré ne peut pas être modifié.');
END;

CREATE TRIGGER IF NOT EXISTS trg_paiement_immutable_delete
BEFORE DELETE ON paiements
BEGIN
    SELECT RAISE(ABORT, 'Un paiement enregistré ne peut pas être supprimé.');
END;

CREATE TRIGGER IF NOT EXISTS trg_commande_payee_non_annulable
BEFORE UPDATE OF statut ON commandes
WHEN NEW.statut = 'annulee'
 AND EXISTS (SELECT 1 FROM paiements WHERE commande_id = OLD.id)
BEGIN
    SELECT RAISE(ABORT, 'Une commande payée ne peut pas être annulée.');
END;

CREATE TRIGGER IF NOT EXISTS trg_commande_echeance_locale_insert
BEFORE INSERT ON commandes
WHEN NEW.date_limite_paiement IS NOT NULL
 AND strftime('%Y-%m-%d %H:%M:%S', NEW.date_limite_paiement) IS NOT NEW.date_limite_paiement
BEGIN
    SELECT RAISE(ABORT, 'L’échéance doit utiliser le format local YYYY-MM-DD HH:MM:SS.');
END;

CREATE TRIGGER IF NOT EXISTS trg_commande_echeance_locale_update
BEFORE UPDATE OF date_limite_paiement ON commandes
WHEN NEW.date_limite_paiement IS NOT NULL
 AND strftime('%Y-%m-%d %H:%M:%S', NEW.date_limite_paiement) IS NOT NEW.date_limite_paiement
BEGIN
    SELECT RAISE(ABORT, 'L’échéance doit utiliser le format local YYYY-MM-DD HH:MM:SS.');
END;

CREATE TRIGGER IF NOT EXISTS trg_ligne_commande_payee_non_modifiable_insert
BEFORE INSERT ON lignes_commande
WHEN EXISTS (SELECT 1 FROM paiements WHERE commande_id = NEW.commande_id)
BEGIN
    SELECT RAISE(ABORT, 'Les lignes d’une commande payée ne peuvent pas être modifiées.');
END;

CREATE TRIGGER IF NOT EXISTS trg_ligne_commande_payee_non_modifiable_update
BEFORE UPDATE ON lignes_commande
WHEN EXISTS (SELECT 1 FROM paiements WHERE commande_id = OLD.commande_id)
BEGIN
    SELECT RAISE(ABORT, 'Les lignes d’une commande payée ne peuvent pas être modifiées.');
END;

CREATE TRIGGER IF NOT EXISTS trg_ligne_commande_payee_non_modifiable_delete
BEFORE DELETE ON lignes_commande
WHEN EXISTS (SELECT 1 FROM paiements WHERE commande_id = OLD.commande_id)
BEGIN
    SELECT RAISE(ABORT, 'Les lignes d’une commande payée ne peuvent pas être modifiées.');
END;

CREATE TRIGGER IF NOT EXISTS trg_produit_prix_positif_insert
BEFORE INSERT ON produits
WHEN NEW.prix <= 0
BEGIN
    SELECT RAISE(ABORT, 'Le tarif du départ doit être supérieur à zéro.');
END;

CREATE TRIGGER IF NOT EXISTS trg_produit_prix_positif_update
BEFORE UPDATE OF prix ON produits
WHEN NEW.prix <= 0
BEGIN
    SELECT RAISE(ABORT, 'Le tarif du départ doit être supérieur à zéro.');
END;

CREATE TRIGGER IF NOT EXISTS trg_produit_date_locale_insert
BEFORE INSERT ON produits
WHEN NEW.date_depart <> ''
 AND strftime('%Y-%m-%d %H:%M:%S', NEW.date_depart) IS NOT NEW.date_depart
BEGIN
    SELECT RAISE(ABORT, 'La date du départ doit utiliser le format local YYYY-MM-DD HH:MM:SS.');
END;

CREATE TRIGGER IF NOT EXISTS trg_produit_date_locale_update
BEFORE UPDATE OF date_depart ON produits
WHEN NEW.date_depart <> ''
 AND strftime('%Y-%m-%d %H:%M:%S', NEW.date_depart) IS NOT NEW.date_depart
BEGIN
    SELECT RAISE(ABORT, 'La date du départ doit utiliser le format local YYYY-MM-DD HH:MM:SS.');
END;

CREATE TRIGGER IF NOT EXISTS trg_place_reservee_dans_capacite
BEFORE INSERT ON places_reservees
WHEN NEW.numero_place > (
    SELECT places_totales FROM produits WHERE id = NEW.produit_id
)
BEGIN
    SELECT RAISE(ABORT, 'Le siège dépasse la capacité du départ.');
END;

CREATE TRIGGER IF NOT EXISTS trg_capacite_couvre_sieges_reserves
BEFORE UPDATE OF places_totales ON produits
WHEN NEW.places_totales < (
    SELECT COALESCE(MAX(numero_place), 0)
    FROM places_reservees
    WHERE produit_id = OLD.id AND active = 1
)
BEGIN
    SELECT RAISE(ABORT, 'La capacité ne peut pas exclure un siège réservé.');
END;

CREATE TRIGGER IF NOT EXISTS trg_utilisateur_cree_fiche_client
AFTER INSERT ON utilisateurs
WHEN NEW.role = 'utilisateur'
BEGIN
    INSERT INTO clients (nom, email, utilisateur_id)
    VALUES (NEW.nom, NEW.email, NEW.id);
END;

CREATE TRIGGER IF NOT EXISTS trg_utilisateur_redevient_client
AFTER UPDATE OF role ON utilisateurs
WHEN NEW.role = 'utilisateur' AND OLD.role <> 'utilisateur'
BEGIN
    INSERT INTO clients (nom, email, utilisateur_id)
    SELECT NEW.nom, NEW.email, NEW.id
    WHERE NOT EXISTS (
        SELECT 1 FROM clients WHERE utilisateur_id = NEW.id
    );
END;

CREATE TRIGGER IF NOT EXISTS trg_client_profil_utilisateur_non_supprimable
BEFORE DELETE ON clients
WHEN OLD.utilisateur_id IS NOT NULL
 AND EXISTS (
     SELECT 1 FROM utilisateurs
     WHERE id = OLD.utilisateur_id AND role = 'utilisateur'
 )
BEGIN
    SELECT RAISE(ABORT, 'Un compte utilisateur doit conserver sa fiche client.');
END;

CREATE TRIGGER IF NOT EXISTS trg_client_profil_utilisateur_non_detachable
BEFORE UPDATE OF utilisateur_id ON clients
WHEN OLD.utilisateur_id IS NOT NULL
 AND OLD.utilisateur_id IS NOT NEW.utilisateur_id
 AND EXISTS (
     SELECT 1 FROM utilisateurs
     WHERE id = OLD.utilisateur_id AND role = 'utilisateur'
 )
BEGIN
    SELECT RAISE(ABORT, 'Une fiche client ne peut pas être détachée de son compte utilisateur.');
END;
