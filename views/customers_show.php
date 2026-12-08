<?php
// views/customers_show.php
// $customer et $reservations viennent de la route.
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($title) ?> - Taxi-brousse</title>
</head>
<body>
    <h1>Fiche passager</h1>
    <p>
        <a href="/passagers">Retour a la liste</a> |
        <a href="/passagers/<?= urlencode((string)$customer['id']) ?>/modifier">Modifier</a> |
        <a href="/passagers/<?= urlencode((string)$customer['id']) ?>/supprimer">Supprimer</a>
    </p>

    <?php require __DIR__ . '/_flash.php'; ?>

    <ul>
        <li><strong>ID :</strong> <?= htmlspecialchars((string)$customer['id']) ?></li>
        <li><strong>Nom :</strong> <?= htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']) ?></li>
        <li><strong>Telephone :</strong> <?= htmlspecialchars($customer['phone']) ?></li>
        <li><strong>Email :</strong> <?= htmlspecialchars($customer['email'] ?? '') ?></li>
        <li><strong>Cree le :</strong> <?= htmlspecialchars($customer['created_at']) ?></li>
    </ul>

    <h2>Reservations</h2>
    <?php if (empty($reservations)): ?>
        <p>Aucune reservation pour ce passager.</p>
    <?php else: ?>
        <table border="1" cellpadding="6" cellspacing="0">
            <thead>
                <tr>
                    <th>Reservation</th>
                    <th>Ligne</th>
                    <th>Depart</th>
                    <th>Places</th>
                    <th>Prix (Ar)</th>
                    <th>Statut</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reservations as $r): ?>
                    <tr>
                        <td>#<?= htmlspecialchars((string)$r['order_id']) ?></td>
                        <td><?= htmlspecialchars($r['line_name']) ?></td>
                        <td><?= htmlspecialchars($r['departure_time']) ?></td>
                        <td><?= htmlspecialchars((string)$r['seats_reserved']) ?></td>
                        <td><?= htmlspecialchars((string)$r['price_ariary']) ?></td>
                        <td><?= htmlspecialchars($r['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</body>
</html>
