<?php
$title = $title ?? 'Renvoyer la vérification';
require __DIR__ . '/partials/header.php';
?>
<div class="page-head">
    <div>
        <p class="muted"><a href="/">Accueil</a> / Renvoyer la vérification</p>
        <h1>Renvoyer le lien de vérification</h1>
        <p class="muted">Entrez votre adresse e-mail pour recevoir un nouveau lien.</p>
    </div>
</div>

<?php require __DIR__ . '/_flash.php'; ?>

<?php if (!empty($message)): ?>
    <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<div class="card">
    <form method="POST" action="/verification-email/renvoyer" data-enhanced="1">
        <div class="form-group">
            <label for="email">Adresse e-mail</label>
            <input type="email" id="email" name="email" required value="<?= htmlspecialchars($old['email'] ?? '') ?>">
        </div>
        <button class="btn" type="submit">Envoyer le lien</button>
    </form>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
