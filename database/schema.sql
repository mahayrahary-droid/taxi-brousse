CREATE TABLE IF NOT EXISTS utilisateurs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE COLLATE NOCASE,
    mot_de_passe TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'utilisateur'
        CHECK (role IN ('administrateur', 'gestionnaire', 'utilisateur')),
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS clients (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    telephone TEXT,
    email TEXT,
    adresse TEXT,
    utilisateur_id INTEGER,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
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
    prix INTEGER NOT NULL CHECK (prix >= 0),
    actif INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1)),
    FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS commandes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    client_id INTEGER,
    date_commande TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    statut TEXT NOT NULL DEFAULT 'en_attente'
        CHECK (statut IN ('en_attente', 'confirmee', 'annulee')),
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

CREATE INDEX IF NOT EXISTS idx_commandes_client_date
    ON commandes(client_id, date_commande DESC);
CREATE INDEX IF NOT EXISTS idx_lignes_commande_commande
    ON lignes_commande(commande_id);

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
