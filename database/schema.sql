-- database/schema.sql
-- Schema SQLite pour le projet taxi-brousse.
-- Les noms des tables/colonnes sont en anglais (consigne du projet).

PRAGMA foreign_keys = ON;

DROP TABLE IF EXISTS order_status_history;
DROP TABLE IF EXISTS audit_log;
DROP TABLE IF EXISTS auth_token;
DROP TABLE IF EXISTS order_line;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS product;
DROP TABLE IF EXISTS category;
DROP TABLE IF EXISTS customer;
DROP TABLE IF EXISTS user;

-- Table des employes de la cooperative.
CREATE TABLE user (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    role TEXT NOT NULL CHECK (role IN ('user', 'manager', 'admin')),
    email_verified_at TEXT NULL, -- Niveau 3 (Midera étape 2) : date de vérification e-mail
    pending_email TEXT NULL,     -- Niveau 3 (Andhy étape 2) : nouvelle adresse en attente
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TEXT NULL
);

-- Table des passagers.
CREATE TABLE customer (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    first_name TEXT NOT NULL,
    last_name TEXT NOT NULL,
    phone TEXT NOT NULL UNIQUE,
    email TEXT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TEXT NULL
);

-- Table des lignes (ex: Tana -> Antsirabe).
CREATE TABLE category (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE,
    departure_city TEXT NOT NULL,
    arrival_city TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TEXT NULL
);

-- Table des voyages (un voyage appartient a une ligne).
CREATE TABLE product (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    category_id INTEGER NOT NULL,
    departure_time TEXT NOT NULL,
    price_ariary INTEGER NOT NULL CHECK (price_ariary > 0),
    seats_total INTEGER NOT NULL CHECK (seats_total > 0),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TEXT NULL,
    FOREIGN KEY (category_id) REFERENCES category(id)
);

-- Table des reservations (une reservation appartient a un passager).
CREATE TABLE orders (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    customer_id INTEGER NOT NULL,
    user_id INTEGER NOT NULL,
    order_date TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status TEXT NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'confirmed', 'cancelled')),
    deleted_at TEXT NULL,
    FOREIGN KEY (customer_id) REFERENCES customer(id),
    FOREIGN KEY (user_id) REFERENCES user(id)
);

-- Table des lignes de reservation (places reservees sur un voyage).
CREATE TABLE order_line (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id INTEGER NOT NULL,
    product_id INTEGER NOT NULL,
    seats_reserved INTEGER NOT NULL CHECK (seats_reserved > 0),
    unit_price_ariary INTEGER NOT NULL CHECK (unit_price_ariary > 0),
    FOREIGN KEY (order_id) REFERENCES orders(id),
    FOREIGN KEY (product_id) REFERENCES product(id)
);

-- =============================
-- Niveau 3 - Etape 1 : jetons à usage général (reset / verify / email_change)
-- =============================
DROP TABLE IF EXISTS auth_token;
CREATE TABLE auth_token (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    type TEXT NOT NULL CHECK (type IN ('reset', 'verify', 'email_change')),
    token_hash TEXT NOT NULL,      -- on stocke seulement le hachage SHA-256 du jeton
    expires_at TEXT NOT NULL,      -- date d'expiration
    used_at TEXT NULL,             -- NULL = pas encore utilisé ; date = utilisé (usage unique)
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES user(id)
);

-- =============================
-- Niveau 3 - Etape 3 : journal des actions sensibles
-- =============================
DROP TABLE IF EXISTS audit_log;
CREATE TABLE audit_log (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NULL,          -- nullable : ex. connexion échouée / action sans utilisateur connu
    action TEXT NOT NULL,          -- ex: login_failed, customer_soft_delete, role_changed
    entity TEXT NULL,              -- ex: user, customer, order
    entity_id INTEGER NULL,
    details TEXT NULL,             -- texte court (JAMAIS de mot de passe ni de jeton)
    ip TEXT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES user(id)
);

-- =============================
-- Niveau 3 - Etape 4 : historique des statuts de réservation
-- =============================
DROP TABLE IF EXISTS order_status_history;
CREATE TABLE order_status_history (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id INTEGER NOT NULL,
    old_status TEXT NULL,
    new_status TEXT NOT NULL,
    user_id INTEGER NULL,
    changed_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id),
    FOREIGN KEY (user_id) REFERENCES user(id)
);
