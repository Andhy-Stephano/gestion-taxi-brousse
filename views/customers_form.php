<?php
$title = $title ?? 'Passager';
require __DIR__ . '/partials/header.php';
?>
<div class="page-head">
    <div>
        <h1><?= htmlspecialchars($title) ?></h1>
        <p class="muted">Renseignez les informations du passager.</p>
    </div>
    <a class="btn btn-secondary" href="/passagers">Retour a la liste</a>
</div>

<div class="card narrow">
    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <strong>Veuillez corriger les erreurs suivantes :</strong>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="<?= htmlspecialchars($action) ?>">
        <input type="hidden" name="form_token" value="<?= htmlspecialchars($formToken) ?>">

        <label for="first_name">Prenom</label>
        <input type="text" id="first_name" name="first_name" value="<?= htmlspecialchars($customer['first_name'] ?? '') ?>" required>
        <?php if (!empty($errors['first_name'])): ?><p class="field-error"><?= htmlspecialchars($errors['first_name']) ?></p><?php endif; ?>

        <label for="last_name">Nom</label>
        <input type="text" id="last_name" name="last_name" value="<?= htmlspecialchars($customer['last_name'] ?? '') ?>" required>
        <?php if (!empty($errors['last_name'])): ?><p class="field-error"><?= htmlspecialchars($errors['last_name']) ?></p><?php endif; ?>

        <label for="phone">Telephone</label>
        <input type="text" id="phone" name="phone" value="<?= htmlspecialchars($customer['phone'] ?? '') ?>" required>
        <p class="muted">Exemple : 0341200001</p>
        <?php if (!empty($errors['phone'])): ?><p class="field-error"><?= htmlspecialchars($errors['phone']) ?></p><?php endif; ?>

        <label for="email">Email (optionnel)</label>
        <input type="email" id="email" name="email" value="<?= htmlspecialchars($customer['email'] ?? '') ?>">
        <?php if (!empty($errors['email'])): ?><p class="field-error"><?= htmlspecialchars($errors['email']) ?></p><?php endif; ?>

        <div class="actions-row">
            <button type="submit" class="btn js-submit">Enregistrer</button>
            <a class="btn btn-secondary" href="/passagers">Annuler</a>
        </div>
    </form>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
