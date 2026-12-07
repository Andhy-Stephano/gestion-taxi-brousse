<?php
// views/404.php
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($title ?? '404') ?> - Taxi-brousse</title>
</head>
<body>
    <h1>404 - Page introuvable</h1>
    <p>La page demandee n'existe pas ou la ressource est introuvable.</p>
    <p><a href="/">Retour a l'accueil</a></p>
</body>
</html>
