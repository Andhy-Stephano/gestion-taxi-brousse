-- database/schema.sql
-- Schema SQLite pour le projet taxi-brousse.
-- Les noms des tables/colonnes sont en anglais (consigne du projet).

PRAGMA foreign_keys = ON;

DROP TABLE IF EXISTS order_status_history;
DROP TABLE IF EXISTS auth_token;
DROP TABLE IF EXISTS order_line;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS product;
DROP TABLE IF EXISTS category;
DROP TABLE IF EXISTS customer;
DROP TABLE IF EXISTS audit_log;
DROP TABLE IF EXISTS user_token;
DROP TABLE IF EXISTS user;

-- Table des employes de la cooperative.
CREATE TABLE user (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    pending_email TEXT NULL,
    email_verified_at TEXT NULL,
    password_hash TEXT NOT NULL,
    role TEXT NOT NULL CHECK (role IN ('user', 'manager', 'admin')),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TEXT NULL
);

-- Jetons a usage general (reset, verify, email_change).
-- On stocke seulement le hachage SHA-256 du jeton, jamais le jeton en clair.
CREATE TABLE user_token (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NULL,
    type TEXT NOT NULL CHECK (type IN ('reset', 'verify', 'email_change')),
    token_hash TEXT NOT NULL,
    expires_at TEXT NOT NULL,
    used_at TEXT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES user(id)
);

CREATE INDEX idx_user_token_hash ON user_token(token_hash);
CREATE INDEX idx_user_token_user_type ON user_token(user_id, type);

-- Journal des actions sensibles (admin). user_id peut etre NULL (ex: action avant connexion).
CREATE TABLE audit_log (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NULL,
    action TEXT NOT NULL,
    entity TEXT NULL,
    entity_id INTEGER NULL,
    details TEXT NULL,
    ip TEXT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES user(id)
);

CREATE INDEX idx_audit_action ON audit_log(action);
CREATE INDEX idx_audit_user ON audit_log(user_id);
CREATE INDEX idx_audit_created ON audit_log(created_at);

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
-- price_ariary = prix du billet (doit etre > 0).
-- seats_total = stock / nombre de places disponibles (peut etre 0 si complet).
CREATE TABLE product (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    category_id INTEGER NOT NULL,
    departure_time TEXT NOT NULL,
    price_ariary INTEGER NOT NULL CHECK (price_ariary > 0),
    seats_total INTEGER NOT NULL CHECK (seats_total >= 0),
    low_stock_threshold INTEGER NOT NULL DEFAULT 5,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TEXT NULL,
    FOREIGN KEY (category_id) REFERENCES category(id)
);

-- Table des reservations (une reservation appartient a un passager).
-- total = somme des lignes (calculee en PHP, prix * quantite).
CREATE TABLE orders (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    customer_id INTEGER NOT NULL,
    user_id INTEGER NOT NULL,
    order_date TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status TEXT NOT NULL DEFAULT 'draft'
        CHECK (status IN ('draft', 'validated', 'delivered', 'cancelled')),
    total INTEGER NOT NULL DEFAULT 0 CHECK (total >= 0),
    deleted_at TEXT NULL,
    FOREIGN KEY (customer_id) REFERENCES customer(id),
    FOREIGN KEY (user_id) REFERENCES user(id)
);

-- Historique des changements de statut d'une reservation (Niveau 3 - etape 4).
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

CREATE INDEX idx_status_history_order ON order_status_history(order_id);

-- Table des lignes de reservation (places reservees sur un voyage).
-- seats_reserved = quantite (quantity), unit_price_ariary = prix unitaire copie (unit_price).
CREATE TABLE order_line (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id INTEGER NOT NULL,
    product_id INTEGER NOT NULL,
    seats_reserved INTEGER NOT NULL CHECK (seats_reserved > 0),
    unit_price_ariary INTEGER NOT NULL CHECK (unit_price_ariary > 0),
    FOREIGN KEY (order_id) REFERENCES orders(id),
    FOREIGN KEY (product_id) REFERENCES product(id)
);

-- Index utiles pour les listes, la recherche et les places disponibles.
CREATE INDEX idx_product_category ON product(category_id);
CREATE INDEX idx_orders_customer ON orders(customer_id);
CREATE INDEX idx_orders_date ON orders(order_date);
CREATE INDEX idx_order_line_order ON order_line(order_id);
CREATE INDEX idx_order_line_product ON order_line(product_id);
