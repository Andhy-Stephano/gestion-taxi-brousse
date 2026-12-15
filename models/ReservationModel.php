<?php
// models/ReservationModel.php
// Modele partage entre les pages web et l'API (aucun SQL dans les routes/controleurs).
// Ressource: reservations (table orders).

class ReservationModel
{
    // =========================
    // API (v1/v2) - alias imposes
    // =========================

    // Liste des reservations pour l'API.
    // $statut, $limite, $decalage sont optionnels pour rester compatibles avec la v1.
    public static function lister(?string $statut = null, ?int $limite = null, int $decalage = 0): array
    {
        $pdo = Database::getConnection();

        $sql = "SELECT o.id,
                       TRIM(c.first_name || ' ' || c.last_name) AS client,
                       o.total AS montant,
                       o.status AS statut,
                       o.order_date AS date_cmd
                FROM orders o
                JOIN customer c ON c.id = o.customer_id
                WHERE o.deleted_at IS NULL";
        $params = [];

        if ($statut !== null && $statut !== '') {
            $sql .= " AND o.status = :statut";
            $params[':statut'] = $statut;
        }

        $sql .= " ORDER BY o.id DESC";

        if ($limite !== null) {
            $sql .= " LIMIT :limite OFFSET :decalage";
        }

        $stmt = $pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        if ($limite !== null) {
            $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
            $stmt->bindValue(':decalage', max(0, $decalage), PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // Nombre total pour la pagination v2.
    public static function compter(?string $statut = null): int
    {
        $pdo = Database::getConnection();
        $sql = "SELECT COUNT(*) FROM orders o WHERE o.deleted_at IS NULL";
        $params = [];
        if ($statut !== null && $statut !== '') {
            $sql .= " AND o.status = :statut";
            $params[':statut'] = $statut;
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    // Retourne une reservation (alias API) ou null.
    public static function trouver(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT o.id,
                    TRIM(c.first_name || ' ' || c.last_name) AS client,
                    o.total AS montant,
                    o.status AS statut,
                    o.order_date AS date_cmd
             FROM orders o
             JOIN customer c ON c.id = o.customer_id
             WHERE o.id = :id AND o.deleted_at IS NULL"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    // Cree une reservation (ecriture : customer_id, statut, date_cmd). Montant en lecture seule.
    public static function creer(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "INSERT INTO orders (customer_id, user_id, order_date, status, total)
             VALUES (:customer_id, :user_id, :order_date, :status, 0)"
        );
        $stmt->execute([
            ':customer_id' => (int) $data['customer_id'],
            ':user_id' => (int) ($data['user_id'] ?? 1),
            ':order_date' => self::normaliserDate((string) $data['date_cmd']),
            ':status' => (string) $data['statut'],
        ]);
        return (int) $pdo->lastInsertId();
    }

    // Modifie une reservation existante. Retourne false si aucune ligne modifiee.
    public static function modifier(int $id, array $data): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "UPDATE orders
             SET customer_id = :customer_id,
                 order_date = :order_date,
                 status = :status
             WHERE id = :id AND deleted_at IS NULL"
        );
        $stmt->execute([
            ':customer_id' => (int) $data['customer_id'],
            ':order_date' => self::normaliserDate((string) $data['date_cmd']),
            ':status' => (string) $data['statut'],
            ':id' => $id,
        ]);
        return $stmt->rowCount() > 0;
    }

    // Suppression logique.
    public static function supprimer(int $id): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "UPDATE orders SET deleted_at = CURRENT_TIMESTAMP WHERE id = :id AND deleted_at IS NULL"
        );
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    // Validation commune (web + API). Retourne un tableau d'erreurs par champ.
    public static function valider(array $data): array
    {
        $erreurs = [];

        $customerId = $data['customer_id'] ?? null;
        if ($customerId === null || $customerId === '' || !ctype_digit((string) $customerId) || (int) $customerId <= 0) {
            $erreurs['customer_id'] = 'obligatoire (entier positif)';
        } else {
            $pdo = Database::getConnection();
            $check = $pdo->prepare("SELECT id FROM customer WHERE id = :id AND deleted_at IS NULL");
            $check->execute([':id' => (int) $customerId]);
            if (!$check->fetch()) {
                $erreurs['customer_id'] = 'client introuvable';
            }
        }

        $statut = $data['statut'] ?? '';
        $statuts = ['draft', 'validated', 'delivered', 'cancelled'];
        if (!in_array($statut, $statuts, true)) {
            $erreurs['statut'] = 'statut invalide (draft, validated, delivered, cancelled)';
        }

        $dateCmd = trim((string) ($data['date_cmd'] ?? ''));
        if ($dateCmd === '') {
            $erreurs['date_cmd'] = 'obligatoire';
        } else {
            $d = DateTime::createFromFormat('Y-m-d', $dateCmd);
            $dt = DateTime::createFromFormat('Y-m-d H:i:s', $dateCmd);
            $dt2 = DateTime::createFromFormat('Y-m-d H:i', $dateCmd);
            $ok = ($d && $d->format('Y-m-d') === $dateCmd)
                || ($dt && $dt->format('Y-m-d H:i:s') === $dateCmd)
                || ($dt2 && $dt2->format('Y-m-d H:i') === $dateCmd);
            if (!$ok) {
                $erreurs['date_cmd'] = 'format attendu AAAA-MM-JJ';
            }
        }

        return $erreurs;
    }

    private static function normaliserDate(string $date): string
    {
        $date = trim($date);
        $d = DateTime::createFromFormat('Y-m-d', $date);
        if ($d && $d->format('Y-m-d') === $date) {
            return $date . ' 00:00:00';
        }
        $dt = DateTime::createFromFormat('Y-m-d H:i', $date);
        if ($dt && $dt->format('Y-m-d H:i') === $date) {
            return $dt->format('Y-m-d H:i:s');
        }
        return $date;
    }

    // =========================
    // Web (pages HTML) - meme modele, pas de SQL dans les routes
    // =========================

    public static function listerWeb(array $f): array
    {
        $pdo = Database::getConnection();
        $where = ["o.deleted_at IS NULL"];
        $params = [];

        if (!empty($f['user_id'])) {
            $where[] = "o.user_id = :uid";
            $params[':uid'] = (int) $f['user_id'];
        }
        if (!empty($f['q'])) {
            $where[] = "(c.first_name LIKE :q OR c.last_name LIKE :q OR (c.first_name || ' ' || c.last_name) LIKE :q)";
            $params[':q'] = '%' . $f['q'] . '%';
        }
        if (!empty($f['status'])) {
            $where[] = "o.status = :status";
            $params[':status'] = $f['status'];
        }
        if (!empty($f['date'])) {
            $where[] = "date(o.order_date) = :date";
            $params[':date'] = $f['date'];
        }
        if (!empty($f['line'])) {
            $where[] = "o.id IN (SELECT ol.order_id FROM order_line ol JOIN product p2 ON p2.id = ol.product_id WHERE p2.category_id = :line)";
            $params[':line'] = (int) $f['line'];
        }
        if (!empty($f['late'])) {
            $where[] = "o.status = 'validated' AND EXISTS (SELECT 1 FROM order_line ol3 JOIN product p3 ON p3.id = ol3.product_id WHERE ol3.order_id = o.id AND p3.departure_time < datetime('now'))";
        }

        $sortMap = [
            'date' => 'o.order_date',
            'passager' => 'c.last_name',
            'total' => 'o.total',
            'statut' => 'o.status',
            'id' => 'o.id'
        ];
        $orderBy = $sortMap[$f['sort'] ?? 'date'] ?? 'o.order_date';
        $dir = strtoupper((string) ($f['dir'] ?? 'DESC')) === 'ASC' ? 'ASC' : 'DESC';

        $sql = "SELECT o.id, o.order_date, o.status, o.total,
                       c.first_name, c.last_name, c.phone,
                       COUNT(ol2.id) AS lines_count
                FROM orders o
                JOIN customer c ON c.id = o.customer_id
                LEFT JOIN order_line ol2 ON ol2.order_id = o.id
                WHERE " . implode(' AND ', $where) . "
                GROUP BY o.id
                ORDER BY " . $orderBy . " " . $dir . ", o.id DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function trouverWeb(int $id, ?int $userIdOnly = null): ?array
    {
        $pdo = Database::getConnection();
        $sql = "SELECT o.id, o.user_id, o.order_date, o.status, o.total,
                       c.first_name, c.last_name, c.phone, c.email
                FROM orders o
                JOIN customer c ON c.id = o.customer_id
                WHERE o.id = :id AND o.deleted_at IS NULL";
        $params = [':id' => $id];
        if ($userIdOnly !== null) {
            $sql .= " AND o.user_id = :uid";
            $params[':uid'] = $userIdOnly;
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function lignesWeb(int $orderId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT ol.seats_reserved, ol.unit_price_ariary,
                    p.departure_time, c.name AS line_name
             FROM order_line ol
             JOIN product p ON p.id = ol.product_id
             JOIN category c ON c.id = p.category_id
             WHERE ol.order_id = :id
             ORDER BY ol.id ASC"
        );
        $stmt->execute([':id' => $orderId]);
        return $stmt->fetchAll();
    }

    // Creation web (transaction + verification stock). Retourne [orderId, errors].
    public static function creerWeb(PDO $pdo, array $input, int $userId): array
    {
        $customerId = trim((string)($input['customer_id'] ?? ''));
        $lineProductIds = $input['product_id'] ?? [];
        $lineQtys = $input['quantity'] ?? [];
        $errors = [];

        if ($customerId === '' || !ctype_digit($customerId)) {
            $errors[] = "Veuillez choisir un passager.";
        } else {
            $stmt = $pdo->prepare("SELECT id FROM customer WHERE id = :id AND deleted_at IS NULL");
            $stmt->execute([':id' => (int)$customerId]);
            if (!$stmt->fetch()) {
                $errors[] = "Passager invalide.";
            }
        }

        $lines = [];
        $max = max(count($lineProductIds), count($lineQtys));
        for ($i = 0; $i < $max; $i++) {
            $pid = trim((string)($lineProductIds[$i] ?? ''));
            $qty = trim((string)($lineQtys[$i] ?? ''));
            if ($pid === '' && $qty === '') {
                continue;
            }
            if ($pid === '' || !ctype_digit($pid)) {
                $errors[] = "Ligne " . ($i + 1) . " : voyage invalide.";
                continue;
            }
            if ($qty === '' || !ctype_digit($qty) || (int)$qty <= 0) {
                $errors[] = "Ligne " . ($i + 1) . " : la quantite doit etre un entier positif.";
                continue;
            }
            $lines[] = ['product_id' => (int)$pid, 'quantity' => (int)$qty];
        }
        if (empty($lines)) {
            $errors[] = "Ajoutez au moins une ligne de reservation.";
        }
        if (!empty($errors)) {
            return [null, $errors];
        }

        try {
            $pdo->beginTransaction();
            $total = 0;
            $prepared = [];

            foreach ($lines as $index => $line) {
                $stmt = $pdo->prepare("SELECT id, price_ariary, seats_total FROM product WHERE id = :id AND deleted_at IS NULL");
                $stmt->execute([':id' => $line['product_id']]);
                $product = $stmt->fetch();
                if (!$product) {
                    throw new RuntimeException("Ligne " . ($index + 1) . " : voyage introuvable.");
                }
                $available = available_seats($pdo, (int)$product['id'], (int)$product['seats_total']);
                if ($line['quantity'] > $available) {
                    throw new RuntimeException("Ligne " . ($index + 1) . " : pas assez de places (reste " . $available . ").");
                }
                $unitPrice = (int)$product['price_ariary'];
                $total += $unitPrice * $line['quantity'];
                $prepared[] = [
                    'product_id' => (int)$product['id'],
                    'quantity' => $line['quantity'],
                    'unit_price_ariary' => $unitPrice,
                ];
            }

            $stmtOrder = $pdo->prepare("INSERT INTO orders (customer_id, user_id, order_date, status, total)
                                        VALUES (:customer_id, :user_id, datetime('now'), 'draft', :total)");
            $stmtOrder->execute([
                ':customer_id' => (int)$customerId,
                ':user_id' => $userId,
                ':total' => $total,
            ]);
            $orderId = (int)$pdo->lastInsertId();

            $stmtLine = $pdo->prepare("INSERT INTO order_line (order_id, product_id, seats_reserved, unit_price_ariary)
                                       VALUES (:order_id, :product_id, :seats_reserved, :unit_price_ariary)");
            foreach ($prepared as $line) {
                $stmtLine->execute([
                    ':order_id' => $orderId,
                    ':product_id' => $line['product_id'],
                    ':seats_reserved' => $line['quantity'],
                    ':unit_price_ariary' => $line['unit_price_ariary'],
                ]);
            }

            $pdo->commit();
            return [$orderId, []];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return [null, [$e->getMessage()]];
        }
    }
}
