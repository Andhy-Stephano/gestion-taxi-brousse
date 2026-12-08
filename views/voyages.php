<?php
// views/voyages.php
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($title ?? 'Voyages') ?> - Taxi-brousse</title>
</head>
<body>
    <h1>Voyages</h1>
    <p><a href="/">Retour a l'accueil</a></p>

    <?php require __DIR__ . '/_flash.php'; ?>

    <?php if (empty($products)): ?>
        <p>Aucun voyage prevu.</p>
    <?php else: ?>
        <table border="1" cellpadding="6" cellspacing="0">
            <thead>
                <tr>
                    <th>Ligne</th>
                    <th>Depart</th>
                    <th>Prix (Ar)</th>
                    <th>Places</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $p): ?>
                    <tr>
                        <td><?= htmlspecialchars($p['line_name']) ?></td>
                        <td><?= htmlspecialchars($p['departure_time']) ?></td>
                        <td><?= htmlspecialchars((string)$p['price_ariary']) ?></td>
                        <td><?= htmlspecialchars((string)$p['seats_total']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</body>
</html>
