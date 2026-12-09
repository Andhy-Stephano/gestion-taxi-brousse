<?php
$title = $title ?? 'Supprimer le passager';
require __DIR__ . '/partials/header.php';
?>
<div class="page-head">
    <div>
        <h1>Confirmer la suppression</h1>
        <p class="muted">Cette action retire le passager de la liste.</p>
    </div>
</div>

<div class="card narrow">
    <p>Voulez-vous vraiment supprimer le passager
        <strong><?= htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']) ?></strong> ?
    </p>

    <form method="POST" action="/passagers/<?= urlencode((string)$customer['id']) ?>/supprimer">
        <input type="hidden" name="form_token" value="<?= htmlspecialchars($formToken) ?>">
        <div class="actions-row">
            <button type="submit" class="btn btn-danger">Oui, supprimer</button>
            <a class="btn btn-secondary" href="/passagers/<?= urlencode((string)$customer['id']) ?>">Annuler</a>
        </div>
    </form>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
