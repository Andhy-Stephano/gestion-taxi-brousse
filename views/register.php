<?php
// views/register.php
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($title) ?> - Taxi-brousse</title>
</head>
<body>
    <h1>Inscription</h1>
    <p><a href="/">Accueil</a></p>

    <?php if (!empty($errors)): ?>
        <ul style="color:red;">
            <?php foreach ($errors as $err): ?>
                <li><?= htmlspecialchars($err) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="post" action="/inscription">
        <p>
            <label>Nom<br>
                <input type="text" name="name" value="<?= htmlspecialchars($old['name'] ?? '') ?>" required>
            </label>
        </p>
        <p>
            <label>Email<br>
                <input type="email" name="email" value="<?= htmlspecialchars($old['email'] ?? '') ?>" required>
            </label>
        </p>
        <p>
            <label>Mot de passe<br>
                <input type="password" name="password" required>
            </label>
        </p>
        <button type="submit">Creer le compte</button>
    </form>

    <p>Deja un compte ? <a href="/connexion">Connexion</a></p>
</body>
</html>
