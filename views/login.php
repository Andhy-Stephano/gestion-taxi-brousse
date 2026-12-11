<?php
$title = $title ?? 'Connexion';
require __DIR__ . '/partials/header.php';
?>
<div class="page-head">
    <div>
        <h1>Connexion</h1>
        <p class="muted">Connectez-vous pour acceder a l'application.</p>
    </div>
</div>

<div class="card narrow">
    <?php require __DIR__ . '/_flash.php'; ?>

    <?php if (!empty($error)): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="post" action="/connexion">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" required>

        <label for="password">Mot de passe</label>
        <input type="password" id="password" name="password" required>

        <div class="actions-row">
            <button type="submit" class="btn">Se connecter</button>
        </div>
    </form>

    <p class="muted"><a href="/mot-de-passe/oublie">Mot de passe oublie ?</a></p>
    <p class="muted">Pas de compte ? <a href="/inscription">Inscription</a></p>
    <p class="muted"><a href="/mot-de-passe-oublie">Mot de passe oublié ?</a></p>
    <p class="muted"><a href="/verification-email/renvoyer">Renvoyer le lien de vérification</a></p>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
