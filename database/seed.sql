-- Active la vérification des clés étrangères pour cette connexion SQLite.
PRAGMA foreign_keys = ON;

-- =========================
-- UTILISATEURS (employees)
-- =========================
-- Mots de passe de démonstration (à changer en vrai projet) :
-- admin@taxi.mg      -> admin123
-- manager@taxi.mg    -> manager123
-- guichet1@taxi.mg   -> guichet123
-- guichet2@taxi.mg   -> guichet123
INSERT INTO user (first_name, last_name, email, password_hash, role, created_at, deleted_at) VALUES
('Solo', 'Admin', 'admin@taxi.mg', '$2y$10$00qNyxlSL99ddOPvhXWqGeR4rAi1uMGHmCIRsHtZkaupaVBaa.N7m', 'admin', CURRENT_TIMESTAMP, NULL),
('Hery', 'Manager', 'manager@taxi.mg', '$2y$10$3KdWpuIdrrKxAFVSoNqUiOJanR.Zm5SupRljDgM1vuYikhIMNIcWa', 'manager', CURRENT_TIMESTAMP, NULL),
('Miora', 'Guichet', 'guichet1@taxi.mg', '$2y$10$0OCwSF33VqSPYJZ89u.4g.mIq6fb/hPH/dpHYMESyEDkg3DHZrw6e', 'user', CURRENT_TIMESTAMP, NULL),
('Tiana', 'Guichet', 'guichet2@taxi.mg', '$2y$10$qdzY3PWaRwCKBlfJ7VbUN.kOT9Tyaz.a6Nz.mRNoYkFG/d8TwofT6', 'user', CURRENT_TIMESTAMP, NULL);

-- =========================
-- PASSAGERS (customers)
-- =========================
INSERT INTO customer (first_name, last_name, phone, email, created_at, deleted_at) VALUES
('Ravo', 'Rakoto', '0341200001', 'ravo.rakoto@example.com', CURRENT_TIMESTAMP, NULL),
('Fara', 'Rasoa', '0331200002', 'fara.rasoa@example.com', CURRENT_TIMESTAMP, NULL),
('Haja', 'Andrianina', '0321200003', 'haja.andrianina@example.com', CURRENT_TIMESTAMP, NULL),
('Lova', 'Raharison', '0341200004', 'lova.raharison@example.com', CURRENT_TIMESTAMP, NULL),
('Mamy', 'Randria', '0331200005', 'mamy.randria@example.com', CURRENT_TIMESTAMP, NULL),
('Noro', 'Razafy', '0321200006', 'noro.razafy@example.com', CURRENT_TIMESTAMP, NULL),
('Tovo', 'Rabe', '0341200007', 'tovo.rabe@example.com', CURRENT_TIMESTAMP, NULL),
('Sariaka', 'Ranaivo', '0331200008', 'sariaka.ranaivo@example.com', CURRENT_TIMESTAMP, NULL),
('Koto', 'Rakotomalala', '0321200009', 'koto.rakotomalala@example.com', CURRENT_TIMESTAMP, NULL),
('Aina', 'Ratsimba', '0341200010', 'aina.ratsimba@example.com', CURRENT_TIMESTAMP, NULL);

-- =========================
-- LIGNES (categories)
-- =========================
INSERT INTO category (name, departure_city, arrival_city, created_at, deleted_at) VALUES
('Tana - Antsirabe', 'Antananarivo', 'Antsirabe', CURRENT_TIMESTAMP, NULL),
('Tana - Toamasina', 'Antananarivo', 'Toamasina', CURRENT_TIMESTAMP, NULL),
('Tana - Fianarantsoa', 'Antananarivo', 'Fianarantsoa', CURRENT_TIMESTAMP, NULL),
('Tana - Mahajanga', 'Antananarivo', 'Mahajanga', CURRENT_TIMESTAMP, NULL);

-- =========================
-- VOYAGES (products)
-- =========================
-- category_id fait référence à category.id
INSERT INTO product (category_id, departure_at, price_ariary, total_seats, created_at, deleted_at) VALUES
(1, '2026-12-10 07:00:00', 20000, 16, CURRENT_TIMESTAMP, NULL),
(1, '2026-12-10 14:00:00', 20000, 16, CURRENT_TIMESTAMP, NULL),
(2, '2026-12-10 08:00:00', 35000, 18, CURRENT_TIMESTAMP, NULL),
(3, '2026-12-11 06:30:00', 40000, 16, CURRENT_TIMESTAMP, NULL),
(4, '2026-12-11 09:00:00', 50000, 18, CURRENT_TIMESTAMP, NULL);

-- =========================
-- RESERVATIONS (orders)
-- =========================
-- customer_id = passager, user_id = employé qui a saisi
INSERT INTO orders (customer_id, user_id, status, reserved_at, created_at, deleted_at) VALUES
(1, 3, 'confirmed', '2026-12-07 09:00:00', CURRENT_TIMESTAMP, NULL),
(2, 3, 'confirmed', '2026-12-07 09:30:00', CURRENT_TIMESTAMP, NULL),
(3, 4, 'pending',   '2026-12-07 10:00:00', CURRENT_TIMESTAMP, NULL);

-- =========================
-- LIGNES DE RESERVATION (order_line)
-- =========================
-- order_id = réservation, product_id = voyage
INSERT INTO order_line (order_id, product_id, seats, unit_price_ariary, created_at, deleted_at) VALUES
(1, 1, 2, 20000, CURRENT_TIMESTAMP, NULL),
(2, 3, 1, 35000, CURRENT_TIMESTAMP, NULL),
(3, 4, 3, 40000, CURRENT_TIMESTAMP, NULL);
