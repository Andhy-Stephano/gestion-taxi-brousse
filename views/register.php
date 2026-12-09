<?php
$title = $title ?? 'Inscription';
require __DIR__ . '/partials/header.php';
?>
<div class="page-head">
    <div>
        <h1>Inscription</h1>
        <p class="muted">Creez un compte employe.</p>
    </div>
</div>

<div class="card narrow">
    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <strong>Veuillez corriger les erreurs suivantes :</strong>
            <ul>
                <?php foreach ($errors as $err): ?>
                    <li><?= htmlspecialchars($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="/inscription">
        <label for="name">Nom</label>
        <input type="text" id="name" name="name" value="<?= htmlspecialchars($old['name'] ?? '') ?>" required>

        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= htmlspecialchars($old['email'] ?? '') ?>" required>

        <label for="password">Mot de passe</label>
        <input type="password" id="password" name="password" required>

        <div class="actions-row">
            <button type="submit" class="btn">Creer le compte</button>
        </div>
    </form>

    <p class="muted">Deja un compte ? <a href="/connexion">Connexion</a></p>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
