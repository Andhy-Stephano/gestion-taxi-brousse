<?php
// database/seed_volume.php
// Insere N reservations de test pour mesurer le temps de la liste.
// Usage (PowerShell) : php database/seed_volume.php 5000
// Remarque : relancer "php database/init.php" pour revenir aux donnees de demo.

$count = isset($argv[1]) ? (int)$argv[1] : 5000;
if ($count < 1) {
    $count = 5000;
}

$dbPath = __DIR__ . '/taxi_brousse.sqlite';
$pdo = new PDO('sqlite:' . $dbPath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA foreign_keys = ON');

$customerIds = $pdo->query("SELECT id FROM customer WHERE deleted_at IS NULL")->fetchAll(PDO::FETCH_COLUMN);
$products = $pdo->query("SELECT id, price_ariary FROM product WHERE deleted_at IS NULL")->fetchAll();

if (empty($customerIds) || empty($products)) {
    fwrite(STDERR, "Il faut d'abord des passagers et des voyages (php database/init.php).\n");
    exit(1);
}

$insertOrder = $pdo->prepare("INSERT INTO orders (customer_id, user_id, order_date, status, total)
                              VALUES (:customer_id, 3, :order_date, 'validated', :total)");
$insertLine = $pdo->prepare("INSERT INTO order_line (order_id, product_id, seats_reserved, unit_price_ariary)
                             VALUES (:order_id, :product_id, 1, :unit_price)");

$start = microtime(true);
$pdo->beginTransaction();
for ($i = 0; $i < $count; $i++) {
    $customerId = $customerIds[array_rand($customerIds)];
    $product = $products[array_rand($products)];
    $date = date('Y-m-d H:i:s', strtotime('-' . random_int(0, 30) . ' days'));
    $total = (int)$product['price_ariary'];

    $insertOrder->execute([
        ':customer_id' => $customerId,
        ':order_date' => $date,
        ':total' => $total,
    ]);
    $orderId = (int)$pdo->lastInsertId();
    $insertLine->execute([
        ':order_id' => $orderId,
        ':product_id' => $product['id'],
        ':unit_price' => $total,
    ]);
}
$pdo->commit();
$elapsed = microtime(true) - $start;

echo "OK : $count reservations inserees en " . round($elapsed, 2) . " s.\n";
echo "Testez ensuite la page /reservations et notez le temps affiche par le navigateur.\n";
