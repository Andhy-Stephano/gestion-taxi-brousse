<?php
$title = $title ?? 'Nouvelle reservation';
require __DIR__ . '/partials/header.php';
$oldLines = $old['lines'] ?? [['product_id' => '', 'quantity' => '1']];
?>
<nav class="breadcrumb"><a href="/">Accueil</a> &rsaquo; <a href="/reservations">Reservations</a> &rsaquo; Nouvelle</nav>
<div class="page-head">
    <div>
        <h1>Nouvelle reservation</h1>
        <p class="muted">Choisir un passager puis ajouter une ou plusieurs lignes.</p>
    </div>
    <a class="btn btn-secondary" href="/reservations">Retour</a>
</div>

<?php require __DIR__ . '/_flash.php'; ?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <strong>Veuillez corriger les erreurs :</strong>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card">
    <form method="POST" action="/reservations">
        <input type="hidden" name="form_token" value="<?= htmlspecialchars($formToken) ?>">

        <label for="customer_id">Passager</label>
        <select id="customer_id" name="customer_id" required>
            <option value="">-- Choisir un passager --</option>
            <?php foreach ($customers as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= (string)($old['customer_id'] ?? '') === (string)$c['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($c['last_name'] . ' ' . $c['first_name'] . ' - ' . $c['phone']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (!empty($errors['customer_id'])): ?><p class="field-error"><?= htmlspecialchars($errors['customer_id']) ?></p><?php endif; ?>

        <h2>Lignes de reservation</h2>
        <div id="lines" data-lines>
            <?php foreach ($oldLines as $line): ?>
                <div class="line-row" data-line-row>
                    <div class="line-product">
                        <label>Voyage</label>
                        <select name="product_id[]" required>
                            <option value="">-- Choisir un voyage --</option>
                            <?php foreach ($products as $p): ?>
                                <option value="<?= (int)$p['id'] ?>"
                                        data-price="<?= (int)$p['price_ariary'] ?>"
                                        data-available="<?= (int)$p['seats_available'] ?>"
                                        <?= (string)($line['product_id'] ?? '') === (string)$p['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($p['line_name'] . ' - ' . $p['departure_time'] . ' (' . $p['seats_available'] . ' places)') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="line-qty">
                        <label>Places</label>
                        <input type="number" name="quantity[]" min="1" step="1" value="<?= htmlspecialchars((string)($line['quantity'] ?? '1')) ?>" required>
                    </div>
                    <div class="line-actions">
                        <button type="button" class="btn btn-secondary" data-remove-line>Retirer</button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if (!empty($errors['lines'])): ?><p class="field-error"><?= htmlspecialchars($errors['lines']) ?></p><?php endif; ?>

        <div class="actions-row" style="margin-top:12px;">
            <button type="button" class="btn btn-secondary" data-add-line>Ajouter une ligne</button>
            <button type="submit" class="btn js-submit">Enregistrer la reservation</button>
            <a class="btn btn-secondary" href="/reservations">Annuler</a>
        </div>
        <p class="muted">Le prix unitaire est copie depuis le voyage au moment de l'enregistrement.</p>
    </form>
</div>

<template data-line-template>
    <div class="line-row" data-line-row>
        <div class="line-product">
            <label>Voyage</label>
            <select name="product_id[]" required>
                <option value="">-- Choisir un voyage --</option>
                <?php foreach ($products as $p): ?>
                    <option value="<?= (int)$p['id'] ?>"
                            data-price="<?= (int)$p['price_ariary'] ?>"
                            data-available="<?= (int)$p['seats_available'] ?>">
                        <?= htmlspecialchars($p['line_name'] . ' - ' . $p['departure_time'] . ' (' . $p['seats_available'] . ' places)') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="line-qty">
            <label>Places</label>
            <input type="number" name="quantity[]" min="1" step="1" value="1" required>
        </div>
        <div class="line-actions">
            <button type="button" class="btn btn-secondary" data-remove-line>Retirer</button>
        </div>
    </div>
</template>
<?php require __DIR__ . '/partials/footer.php'; ?>
