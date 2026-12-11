<?php
$title = $title ?? 'Vérification e-mail requise';
require __DIR__ . '/partials/header.php';
?>
<div class="page-head">
    <div>
        <p class="muted"><a href="/">Accueil</a> / Vérification e-mail</p>
        <h1>Vérification de l'adresse e-mail requise</h1>
        <p class="muted">Votre compte est connecté, mais votre adresse e-mail n'est pas encore vérifiée.</p>
    </div>
</div>

<?php require __DIR__ . '/_flash.php'; ?>

<div class="card">
    <p>Vous pouvez consulter les informations, mais vous devez vérifier votre adresse e-mail avant de créer ou modifier une réservation.</p>
    <p><a class="btn" href="/verification-email/renvoyer">Renvoyer le lien de vérification</a></p>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
