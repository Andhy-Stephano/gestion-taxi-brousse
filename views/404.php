<?php
$title = $title ?? 'Page introuvable';
require __DIR__ . '/partials/header.php';
?>
<div class="card narrow">
    <h1>404 - Page introuvable</h1>
    <p>La page demandee n'existe pas ou la ressource est introuvable.</p>
    <div class="actions-row">
        <a class="btn" href="/">Retour a l'accueil</a>
    </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
