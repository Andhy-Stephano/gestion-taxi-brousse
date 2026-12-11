<?php
$title = $title ?? 'Supprimer le voyage';
require __DIR__ . '/partials/header.php';
?>
<nav class="breadcrumb"><a href="/">Accueil</a> &rsaquo; <a href="/voyages">Voyages</a> &rsaquo; Supprimer</nav>
<div class="page-head">
    <div>
        <h1>Supprimer le voyage</h1>
        <p class="muted">Confirmer la suppression logique du voyage.</p>
    </div>
    <a class="btn btn-secondary" href="/voyages">Retour</a>
</div>

<div class="card narrow">
    <p>Voulez-vous vraiment supprimer le voyage
        <strong>#<?= htmlspecialchars((string)$product['id']) ?></strong>
        du <?= htmlspecialchars($product['departure_time']) ?> ?</p>
    <p class="muted">La ligne sera conservee en base (suppression logique via <code>deleted_at</code>) mais masquee des listes.</p>
    <form method="POST" action="/voyages/<?= urlencode((string)$product['id']) ?>/supprimer">
        <input type="hidden" name="form_token" value="<?= htmlspecialchars($formToken) ?>">
        <div class="actions-row">
            <button type="submit" class="btn btn-danger js-submit">Confirmer la suppression</button>
            <a class="btn btn-secondary" href="/voyages">Annuler</a>
        </div>
    </form>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
