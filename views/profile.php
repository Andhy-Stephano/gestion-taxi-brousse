<?php
$title = $title ?? 'Mon profil';
require __DIR__ . '/partials/header.php';
?>
<div class="page-head">
    <div>
        <h1>Mon profil</h1>
        <p class="muted">Modifier vos informations et votre mot de passe.</p>
    </div>
</div>

<?php require __DIR__ . '/_flash.php'; ?>

<div class="grid-2">
    <div class="card">
        <h2>Informations</h2>
        <?php if (!empty($infoErrors)): ?>
            <div class="alert alert-error">
                <ul>
                    <?php foreach ($infoErrors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        <form method="POST" action="/profil">
            <input type="hidden" name="form_token" value="<?= htmlspecialchars($formTokenInfo) ?>">
            <label for="name">Nom</label>
            <input type="text" id="name" name="name" value="<?= htmlspecialchars($profile['name']) ?>" required>
            <?php if (!empty($infoErrors['name'])): ?><p class="field-error"><?= htmlspecialchars($infoErrors['name']) ?></p><?php endif; ?>

            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= htmlspecialchars($profile['email']) ?>" required>
            <?php if (!empty($infoErrors['email'])): ?><p class="field-error"><?= htmlspecialchars($infoErrors['email']) ?></p><?php endif; ?>
            <?php if (!empty($profile['pending_email'])): ?>
                <p class="muted">Nouvelle adresse en attente de confirmation : <strong><?= htmlspecialchars($profile['pending_email']) ?></strong>.</p>
            <?php endif; ?>

            <p class="muted">Role : <?= htmlspecialchars($profile['role']) ?> (non modifiable).</p>

            <div class="actions-row">
                <button type="submit" class="btn js-submit">Enregistrer</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Changer le mot de passe</h2>
        <?php if (!empty($passwordErrors)): ?>
            <div class="alert alert-error">
                <ul>
                    <?php foreach ($passwordErrors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        <form method="POST" action="/profil/mot-de-passe">
            <input type="hidden" name="form_token" value="<?= htmlspecialchars($formTokenPassword) ?>">
            <label for="old_password">Ancien mot de passe</label>
            <input type="password" id="old_password" name="old_password" required>
            <?php if (!empty($passwordErrors['old_password'])): ?><p class="field-error"><?= htmlspecialchars($passwordErrors['old_password']) ?></p><?php endif; ?>

            <label for="new_password">Nouveau mot de passe</label>
            <input type="password" id="new_password" name="new_password" required>
            <?php if (!empty($passwordErrors['new_password'])): ?><p class="field-error"><?= htmlspecialchars($passwordErrors['new_password']) ?></p><?php endif; ?>

            <label for="confirm_password">Confirmation</label>
            <input type="password" id="confirm_password" name="confirm_password" required>
            <?php if (!empty($passwordErrors['confirm_password'])): ?><p class="field-error"><?= htmlspecialchars($passwordErrors['confirm_password']) ?></p><?php endif; ?>

            <div class="actions-row">
                <button type="submit" class="btn js-submit">Changer le mot de passe</button>
            </div>
        </form>
    </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
