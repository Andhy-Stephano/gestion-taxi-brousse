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
        <a class="btn secondary" href="/voyages">Retour à la liste</a>
    </div>
</div>

<?php require __DIR__ . '/_flash.php'; ?>

<?php if (!empty($errors)): ?>
    <div class="flash error">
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

        <p>
            <label for="category_id">Ligne</label><br>
            <select id="category_id" name="category_id" required>
                <option value="">-- Choisir une ligne --</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= htmlspecialchars((string)$cat['id']) ?>"
                        <?= ((string)($product['category_id'] ?? '') === (string)$cat['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>

        <p>
            <label for="departure_time">Date et heure de départ</label><br>
            <input type="datetime-local" id="departure_time" name="departure_time"
                   value="<?= htmlspecialchars($product['departure_time'] ?? '') ?>" required>
        </p>

        <p>
            <label for="price_ariary">Prix (Ar)</label><br>
            <input type="number" id="price_ariary" name="price_ariary" min="1" step="1"
                   value="<?= htmlspecialchars((string)($product['price_ariary'] ?? '')) ?>" required>
        </p>

        <p>
            <label for="seats_total">Places disponibles</label><br>
            <input type="number" id="seats_total" name="seats_total" min="1" step="1"
                   value="<?= htmlspecialchars((string)($product['seats_total'] ?? '')) ?>" required>
        </p>

        <button class="btn" type="submit">Enregistrer</button>
    </form>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
