<?php
$title = $title ?? 'Suppression definitive';
require __DIR__ . '/partials/header.php';
?>
<div class="page-head">
    <div>
        <h1>Suppression definitive du passager</h1>
        <p class="muted">Action reservee a l'administrateur.</p>
    </div>
</div>

<?php require __DIR__ . '/_flash.php'; ?>

<div class="card">
    <p><strong>Attention :</strong> cette action supprime definitivement le passager de la base.</p>
    <p>Passager : <strong><?= htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']) ?></strong></p>

    <form method="POST" action="/passagers/<?= urlencode((string)$customer['id']) ?>/supprimer-definitif">
        <input type="hidden" name="form_token" value="<?= htmlspecialchars($formToken) ?>">
        <button class="btn" type="submit">Supprimer definitivement</button>
        <a class="btn btn-secondary" href="/passagers/<?= urlencode((string)$customer['id']) ?>">Annuler</a>
    </form>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
