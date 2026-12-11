<?php
$title = $title ?? 'Mot de passe oublie';
require __DIR__ . '/partials/header.php';
?>
<div class="page-head">
    <div>
        <h1>Mot de passe oublie</h1>
        <p class="muted">Saisissez votre adresse. Si un compte existe, un lien sera envoye.</p>
    </div>
</div>

<div class="card narrow">
    <?php require __DIR__ . '/_flash.php'; ?>

    <form method="post" action="/mot-de-passe/oublie">
        <input type="hidden" name="form_token" value="<?= htmlspecialchars($formToken) ?>">

        <label for="email">Email</label>
        <input type="email" id="email" name="email" required>

        <div class="actions-row">
            <button type="submit" class="btn js-submit">Envoyer le lien</button>
        </div>
    </form>

    <p class="muted"><a href="/connexion">Retour a la connexion</a></p>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
