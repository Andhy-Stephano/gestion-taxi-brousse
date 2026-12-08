<?php
// views/customers_form.php
// Variables attendues : $title, $action, $customer, $errors, $formToken
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($title) ?> - Taxi-brousse</title>
</head>
<body>
    <h1><?= htmlspecialchars($title) ?></h1>
    <p><a href="/passagers">Retour a la liste</a></p>

    <?php if (!empty($errors)): ?>
        <div style="color: red;">
            <p>Veuillez corriger les erreurs suivantes :</p>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="<?= htmlspecialchars($action) ?>">
        <!-- Token anti double envoi / protection CSRF simple -->
        <input type="hidden" name="form_token" value="<?= htmlspecialchars($formToken) ?>">

        <p>
            <label for="first_name">Prénom :</label><br>
            <input type="text" id="first_name" name="first_name" value="<?= htmlspecialchars($customer['first_name'] ?? '') ?>" required>
        </p>

        <p>
            <label for="last_name">Nom :</label><br>
            <input type="text" id="last_name" name="last_name" value="<?= htmlspecialchars($customer['last_name'] ?? '') ?>" required>
        </p>

        <p>
            <label for="phone">Téléphone :</label><br>
            <input type="text" id="phone" name="phone" value="<?= htmlspecialchars($customer['phone'] ?? '') ?>" required>
            <br><small>Exemple : 0341200001</small>
        </p>

        <p>
            <label for="email">Email (optionnel) :</label><br>
            <input type="email" id="email" name="email" value="<?= htmlspecialchars($customer['email'] ?? '') ?>">
        </p>

        <p>
            <button type="submit">Enregistrer</button>
        </p>
    </form>
</body>
</html>
