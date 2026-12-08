<?php
// views/customers_list.php
// $customers, $page, $totalPages sont envoyes par la route.
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($title) ?> - Taxi-brousse</title>
</head>
<body>
    <h1>Liste des passagers</h1>
    <p><a href="/">Accueil</a> | <a href="/passagers/nouveau">Nouveau passager</a></p>

    <?php if (empty($customers)): ?>
        <p>Aucun passager pour le moment.</p>
    <?php else: ?>
        <table border="1" cellpadding="6" cellspacing="0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nom</th>
                    <th>Telephone</th>
                    <th>Email</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($customers as $c): ?>
                    <tr>
                        <td><?= htmlspecialchars((string)$c['id']) ?></td>
                        <td><?= htmlspecialchars($c['first_name'] . ' ' . $c['last_name']) ?></td>
                        <td><?= htmlspecialchars($c['phone']) ?></td>
                        <td><?= htmlspecialchars($c['email'] ?? '') ?></td>
                        <td><a href="/passagers/<?= urlencode((string)$c['id']) ?>">Voir</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <p>
            Page <?= $page ?> / <?= $totalPages ?>
            <?php if ($page > 1): ?>
                - <a href="/passagers?page=<?= $page - 1 ?>">Precedent</a>
            <?php endif; ?>
            <?php if ($page < $totalPages): ?>
                - <a href="/passagers?page=<?= $page + 1 ?>">Suivant</a>
            <?php endif; ?>
        </p>
    <?php endif; ?>
</body>
</html>
