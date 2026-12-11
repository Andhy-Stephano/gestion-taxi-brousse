<?php
$title = $title ?? 'Suppression definitive';
require __DIR__ . '/partials/header.php';
?>
<div class="page-head">
    <div>
        <h1>Suppression definitive du voyage</h1>
        <p class="muted">Action reservee a l'administrateur.</p>
    </div>
</div>

<?php require __DIR__ . '/_flash.php'; ?>

<div class="card">
    <p><strong>Attention :</strong> cette action supprime definitivement le voyage de la base.</p>
    <p>Voyage : <strong><?= htmlspecialchars($product['line_name']) ?></strong> - <?= htmlspecialchars($product['departure_time']) ?></p>

    <form method="POST" action="/voyages/<?= urlencode((string)$product['id']) ?>/supprimer-definitif">
        <input type="hidden" name="form_token" value="<?= htmlspecialchars($formToken) ?>">
        <button class="btn" type="submit">Supprimer definitivement</button>
        <a class="btn btn-secondary" href="/voyages">Annuler</a>
    </form>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
