<?php
// views/403.php
// Page affichée quand un utilisateur connecté n'a pas le bon rôle.
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($title ?? 'Accès refusé') ?> - Taxi-brousse</title>
</head>
<body>
    <h1>403 - Accès refusé</h1>
    <p>Vous n'avez pas le droit d'accéder à cette page.</p>
    <p><a href="/">Retour à l'accueil</a></p>
</body>
</html>
