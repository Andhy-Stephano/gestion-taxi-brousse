<?php
// views/voyages_form.php
// Variables attendues : $title, $action, $product, $categories, $errors, $formToken
$title = $title ?? 'Voyage';
require __DIR__ . '/partials/header.php';
?>
<div class="page-head">
    <div>
        <h1><?= htmlspecialchars($title) ?></h1>
        <p class="muted">Renseigner les informations du voyage.</p>
    </div>
    <div>
        <a class="btn btn-secondary" href="/voyages">Retour a la liste</a>
    </div>
</div>

<?php require __DIR__ . '/_flash.php'; ?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <p><strong>Veuillez corriger les erreurs :</strong></p>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card">
    <form method="POST" action="<?= htmlspecialchars($action) ?>">
        <input type="hidden" name="form_token" value="<?= htmlspecialchars($formToken) ?>">

        <label for="category_id">Ligne</label>
        <select id="category_id" name="category_id" required>
            <option value="">-- Choisir une ligne --</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= htmlspecialchars((string)$cat['id']) ?>"
                    <?= ((string)($product['category_id'] ?? '') === (string)$cat['id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cat['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (!empty($errors['category_id'])): ?><p class="field-error"><?= htmlspecialchars($errors['category_id']) ?></p><?php endif; ?>

        <label for="departure_time">Date et heure de depart</label>
        <input type="datetime-local" id="departure_time" name="departure_time"
               value="<?= htmlspecialchars($product['departure_time'] ?? '') ?>" required>
        <?php if (!empty($errors['departure_time'])): ?><p class="field-error"><?= htmlspecialchars($errors['departure_time']) ?></p><?php endif; ?>

        <label for="price_ariary">Prix (Ar)</label>
        <input type="number" id="price_ariary" name="price_ariary" min="1" step="1"
               value="<?= htmlspecialchars((string)($product['price_ariary'] ?? '')) ?>" required>
        <?php if (!empty($errors['price_ariary'])): ?><p class="field-error"><?= htmlspecialchars($errors['price_ariary']) ?></p><?php endif; ?>

        <label for="seats_total">Places disponibles</label>
        <input type="number" id="seats_total" name="seats_total" min="0" step="1"
               value="<?= htmlspecialchars((string)($product['seats_total'] ?? '')) ?>" required>
        <?php if (!empty($errors['seats_total'])): ?><p class="field-error"><?= htmlspecialchars($errors['seats_total']) ?></p><?php endif; ?>

        <label for="low_stock_threshold">Seuil d'alerte stock bas</label>
        <input type="number" id="low_stock_threshold" name="low_stock_threshold" min="0" step="1"
               value="<?= htmlspecialchars((string)($product['low_stock_threshold'] ?? '5')) ?>" required>
        <p class="muted">Alerte quand les places restantes sont <= ce seuil.</p>
        <?php if (!empty($errors['low_stock_threshold'])): ?><p class="field-error"><?= htmlspecialchars($errors['low_stock_threshold']) ?></p><?php endif; ?>

        <div class="actions-row">
            <button class="btn js-submit" type="submit">Enregistrer</button>
            <a class="btn btn-secondary" href="/voyages">Annuler</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
