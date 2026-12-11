-- Seed compatible avec database/schema.sql
PRAGMA foreign_keys = ON;

INSERT INTO user (name, email, password_hash, role, email_verified_at) VALUES
('Solo Admin', 'admin@taxi.mg', '$2y$10$00qNyxlSL99ddOPvhXWqGeR4rAi1uMGHmCIRsHtZkaupaVBaa.N7m', 'admin', '2026-12-01 00:00:00'),
('Hery Manager', 'manager@taxi.mg', '$2y$10$3KdWpuIdrrKxAFVSoNqUiOJanR.Zm5SupRljDgM1vuYikhIMNIcWa', 'manager', '2026-12-01 00:00:00'),
('Miora Guichet', 'guichet1@taxi.mg', '$2y$10$0OCwSF33VqSPYJZ89u.4g.mIq6fb/hPH/dpHYMESyEDkg3DHZrw6e', 'user', '2026-12-01 00:00:00'),
('Tiana Guichet', 'guichet2@taxi.mg', '$2y$10$qdzY3PWaRwCKBlfJ7VbUN.kOT9Tyaz.a6Nz.mRNoYkFG/d8TwofT6', 'user', '2026-12-01 00:00:00');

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

INSERT INTO category (name, departure_city, arrival_city) VALUES
('Tana - Antsirabe', 'Antananarivo', 'Antsirabe'),
('Tana - Toamasina', 'Antananarivo', 'Toamasina'),
('Tana - Fianarantsoa', 'Antananarivo', 'Fianarantsoa'),
('Tana - Mahajanga', 'Antananarivo', 'Mahajanga');

INSERT INTO product (category_id, departure_time, price_ariary, seats_total) VALUES
(1, '2026-12-10 07:00:00', 20000, 16),
(1, '2026-12-10 14:00:00', 20000, 16),
(2, '2026-12-10 08:00:00', 35000, 18),
(3, '2026-12-11 06:30:00', 40000, 16),
(4, '2026-12-11 09:00:00', 50000, 18);

INSERT INTO orders (customer_id, user_id, status, order_date) VALUES
(1, 3, 'confirmed', '2026-12-07 09:00:00'),
(2, 3, 'confirmed', '2026-12-07 09:30:00'),
(3, 4, 'pending',   '2026-12-07 10:00:00');

INSERT INTO order_line (order_id, product_id, seats_reserved, unit_price_ariary) VALUES
(1, 1, 2, 20000),
(2, 3, 1, 35000),
(3, 4, 3, 40000);
