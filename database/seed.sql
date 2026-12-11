-- database/seed.sql
-- Donnees de demonstration compatibles avec database/schema.sql.
PRAGMA foreign_keys = ON;

-- Comptes de demonstration (mots de passe : admin123, manager123, guichet123).
INSERT INTO user (name, email, password_hash, role, email_verified_at) VALUES
('Solo Admin', 'admin@taxi.mg', '$2y$10$00qNyxlSL99ddOPvhXWqGeR4rAi1uMGHmCIRsHtZkaupaVBaa.N7m', 'admin', CURRENT_TIMESTAMP),
('Hery Manager', 'manager@taxi.mg', '$2y$10$3KdWpuIdrrKxAFVSoNqUiOJanR.Zm5SupRljDgM1vuYikhIMNIcWa', 'manager', CURRENT_TIMESTAMP),
('Miora Guichet', 'guichet1@taxi.mg', '$2y$10$0OCwSF33VqSPYJZ89u.4g.mIq6fb/hPH/dpHYMESyEDkg3DHZrw6e', 'user', CURRENT_TIMESTAMP),
('Tiana Guichet', 'guichet2@taxi.mg', '$2y$10$qdzY3PWaRwCKBlfJ7VbUN.kOT9Tyaz.a6Nz.mRNoYkFG/d8TwofT6', 'user', CURRENT_TIMESTAMP);

INSERT INTO customer (first_name, last_name, phone, email) VALUES
('Ravo', 'Rakoto', '0341200001', 'ravo.rakoto@example.com'),
('Fara', 'Rasoa', '0331200002', 'fara.rasoa@example.com'),
('Haja', 'Andrianina', '0321200003', 'haja.andrianina@example.com'),
('Lova', 'Raharison', '0341200004', 'lova.raharison@example.com'),
('Mamy', 'Randria', '0331200005', 'mamy.randria@example.com'),
('Noro', 'Razafy', '0321200006', 'noro.razafy@example.com'),
('Tovo', 'Rabe', '0341200007', 'tovo.rabe@example.com'),
('Sariaka', 'Ranaivo', '0331200008', 'sariaka.ranaivo@example.com'),
('Koto', 'Rakotomalala', '0321200009', 'koto.rakotomalala@example.com'),
('Aina', 'Ratsimba', '0341200010', 'aina.ratsimba@example.com');

-- 4 lignes (category).
INSERT INTO category (name, departure_city, arrival_city) VALUES
('Tana - Antsirabe', 'Antananarivo', 'Antsirabe'),
('Tana - Toamasina', 'Antananarivo', 'Toamasina'),
('Tana - Fianarantsoa', 'Antananarivo', 'Fianarantsoa'),
('Tana - Mahajanga', 'Antananarivo', 'Mahajanga');

-- Une dizaine de voyages (product).
INSERT INTO product (category_id, departure_time, price_ariary, seats_total, low_stock_threshold) VALUES
(1, '2026-12-10 07:00:00', 20000, 16, 5),
(1, '2026-12-11 14:00:00', 20000, 16, 5),
(1, '2026-12-13 06:30:00', 20000, 16, 5),
(2, '2026-12-11 08:00:00', 35000, 18, 5),
(2, '2026-12-11 15:00:00', 35000, 18, 5),
(2, '2026-12-13 07:00:00', 35000, 18, 5),
(3, '2026-12-12 06:30:00', 40000, 16, 5),
(3, '2026-12-13 08:00:00', 40000, 3, 5),
(4, '2026-12-12 09:00:00', 50000, 18, 5),
(4, '2026-12-13 06:00:00', 50000, 18, 5);

-- Reservations (orders) reparties sur les 7 derniers jours pour le tableau de bord.
-- total = somme des lignes ci-dessous.
INSERT INTO orders (customer_id, user_id, order_date, status, total) VALUES
(1, 3, datetime('now', '-6 days'), 'validated', 40000),
(2, 3, datetime('now', '-5 days'), 'validated', 35000),
(3, 4, datetime('now', '-4 days'), 'validated', 120000),
(4, 3, datetime('now', '-3 days'), 'delivered', 40000),
(5, 4, datetime('now', '-2 days'), 'validated', 50000),
(6, 3, datetime('now', '-1 day'),  'validated', 70000),
(7, 4, datetime('now'),           'draft',     40000),
(8, 3, datetime('now'),           'validated', 20000),
(9, 3, datetime('now', '-2 days'), 'cancelled', 80000),
(10, 4, datetime('now', '-1 day'), 'delivered', 50000);

-- Lignes de reservation (seats_reserved = quantite, unit_price_ariary = prix copie).
INSERT INTO order_line (order_id, product_id, seats_reserved, unit_price_ariary) VALUES
(1, 1, 2, 20000),
(2, 4, 1, 35000),
(3, 7, 3, 40000),
(4, 2, 2, 20000),
(5, 9, 1, 50000),
(6, 5, 2, 35000),
(7, 7, 1, 40000),
(8, 1, 1, 20000),
(9, 8, 2, 40000),
(10, 10, 1, 50000);
