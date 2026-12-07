<?php
// views/home.php
// Vue simple pour la page d'accueil.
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

    <nav>
        <ul>
            <li><a href="/">Accueil</a></li>
            <li><a href="/voyages">Voyages</a></li>
            <li><a href="/passagers">Passagers</a></li>
            <li><a href="/inscription">Inscription</a></li>
            <li><a href="/connexion">Connexion</a></li>
        </ul>
    </nav>
</body>
</html>
