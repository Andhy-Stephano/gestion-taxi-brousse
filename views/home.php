<?php
// views/home.php
// Vue simple pour la page d'accueil.
$user = $_SESSION['user'] ?? null;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($title ?? 'Accueil') ?> - Taxi-brousse</title>
</head>
<body>
    <h1>Bienvenue a la cooperative taxi-brousse</h1>
    <p>Application de gestion des passagers, voyages et reservations.</p>

    <?php if ($user): ?>
        <p>Connecté : <?= htmlspecialchars($user['name']) ?> (rôle : <?= htmlspecialchars($user['role']) ?>)</p>
    <?php endif; ?>

    <nav>
        <ul>
            <li><a href="/">Accueil</a></li>
            <li><a href="/voyages">Voyages</a></li>
            <li><a href="/passagers">Passagers</a></li>
            <?php if (!$user): ?>
                <li><a href="/inscription">Inscription</a></li>
                <li><a href="/connexion">Connexion</a></li>
            <?php else: ?>
                <li><a href="/gestion">Gestion</a> (manager/admin)</li>
                <li><a href="/admin">Admin</a> (admin)</li>
                <li>
                    <form method="POST" action="/deconnexion" style="display:inline;">
                        <button type="submit">Se déconnecter</button>
                    </form>
                </li>
            <?php endif; ?>
        </ul>
    </nav>
</body>
</html>
