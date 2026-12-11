<?php
$title = $title ?? 'Nouveau mot de passe';
require __DIR__ . '/partials/header.php';
?>
<div class="page-head">
    <div>
        <p class="muted"><a href="/">Accueil</a> / Nouveau mot de passe</p>
        <h1>Choisir un nouveau mot de passe</h1>
        <p class="muted">Le lien est valable une seule fois et pour une durée limitée.</p>
    </div>
</div>

<?php require __DIR__ . '/_flash.php'; ?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card">
    <form method="POST" action="/reinitialiser-mot-de-passe" data-enhanced="1">
        <input type="hidden" name="token" value="<?= htmlspecialchars($token ?? '') ?>">
        <div class="form-group">
            <label for="password">Nouveau mot de passe</label>
            <input type="password" id="password" name="password" required minlength="6">
        </div>
        <div class="form-group">
            <label for="password_confirm">Confirmer le mot de passe</label>
            <input type="password" id="password_confirm" name="password_confirm" required minlength="6">
        </div>
        <button class="btn" type="submit">Enregistrer le mot de passe</button>
    </form>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
