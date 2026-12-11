<?php
$title = 'Suppression définitive';
require __DIR__ . '/partials/header.php';
?>
<div class="page-head">
    <div>
        <h1>Suppression définitive du passager</h1>
        <p class="muted">Action réservée à l'administrateur.</p>
    </div>
</div>

<?php require __DIR__ . '/_flash.php'; ?>

<div class="card">
    <p><strong>Attention :</strong> cette action supprime définitivement le passager de la base.</p>
    <p>Passager : <strong><?= htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']) ?></strong></p>

    <form method="POST" action="/passagers/<?= urlencode((string)$customer['id']) ?>/supprimer-definitif">
        <input type="hidden" name="form_token" value="<?= htmlspecialchars($formToken) ?>">
        <button class="btn danger" type="submit">Supprimer définitivement</button>
        <a class="btn secondary" href="/passagers/<?= urlencode((string)$customer['id']) ?>">Annuler</a>
    </form>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
