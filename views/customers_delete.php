<?php
// views/customers_delete.php
// Variables attendues : $title, $customer, $formToken
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($title) ?> - Taxi-brousse</title>
</head>
<body>
    <h1>Confirmer la suppression</h1>

    <p>Voulez-vous vraiment supprimer le passager
        <strong><?= htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']) ?></strong> ?
    </p>

    <form method="POST" action="/passagers/<?= urlencode((string)$customer['id']) ?>/supprimer">
        <input type="hidden" name="form_token" value="<?= htmlspecialchars($formToken) ?>">
        <button type="submit">Oui, supprimer</button>
        <a href="/passagers/<?= urlencode((string)$customer['id']) ?>">Non, annuler</a>
    </form>
</body>
</html>
