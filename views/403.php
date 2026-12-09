<?php
$title = $title ?? 'Acces refuse';
require __DIR__ . '/partials/header.php';
?>
<div class="card narrow">
    <h1>403 - Acces refuse</h1>
    <p>Vous n'avez pas le droit d'acceder a cette page.</p>
    <div class="actions-row">
        <a class="btn" href="/">Retour a l'accueil</a>
    </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
