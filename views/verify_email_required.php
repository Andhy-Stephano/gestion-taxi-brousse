<?php
$title = $title ?? 'Verification e-mail requise';
require __DIR__ . '/partials/header.php';
?>
<div class="page-head">
    <div>
        <p class="muted"><a href="/">Accueil</a> / Verification e-mail</p>
        <h1>Verification de l'adresse e-mail requise</h1>
        <p class="muted">Votre compte est connecte, mais votre adresse e-mail n'est pas encore verifiee.</p>
    </div>
</div>

<?php require __DIR__ . '/_flash.php'; ?>

<div class="card">
    <p>Vous pouvez consulter les informations, mais vous devez verifier votre adresse e-mail avant de creer ou modifier une reservation.</p>
    <p><a class="btn" href="/verification-email/renvoyer">Renvoyer le lien de verification</a></p>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
