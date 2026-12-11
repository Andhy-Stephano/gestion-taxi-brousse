<?php
$title = 'Suppression définitive';
require __DIR__ . '/partials/header.php';
?>
<div class="page-head">
    <div>
        <h1>Suppression définitive du voyage</h1>
        <p class="muted">Action réservée à l'administrateur.</p>
    </div>
</div>

<?php require __DIR__ . '/_flash.php'; ?>

<div class="card">
    <p><strong>Attention :</strong> cette action supprime définitivement le voyage de la base.</p>
    <p>Voyage : <strong><?= htmlspecialchars($product['line_name']) ?></strong> - <?= htmlspecialchars($product['departure_time']) ?></p>

    <form method="POST" action="/voyages/<?= urlencode((string)$product['id']) ?>/supprimer-definitif">
        <input type="hidden" name="form_token" value="<?= htmlspecialchars($formToken) ?>">
        <button class="btn danger" type="submit">Supprimer définitivement</button>
        <a class="btn secondary" href="/voyages">Annuler</a>
    </form>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
