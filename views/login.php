<?php
// views/login.php
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($title) ?> - Taxi-brousse</title>
</head>
<body>
    <h1>Connexion</h1>
    <p><a href="/">Accueil</a></p>

    <?php require __DIR__ . '/_flash.php'; ?>

    <?php if (!empty($error)): ?>
        <p style="color:red;"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="post" action="/connexion">
        <p>
            <label>Email<br>
                <input type="email" name="email" required>
            </label>
        </p>
        <p>
            <label>Mot de passe<br>
                <input type="password" name="password" required>
            </label>
        </p>
        <button type="submit">Se connecter</button>
    </form>

    <p>Pas de compte ? <a href="/inscription">Inscription</a></p>
</body>
</html>
