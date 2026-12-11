<?php
$title = $title ?? 'Detail du voyage';
require __DIR__ . '/partials/header.php';
$currentUser = $_SESSION['user'] ?? null;
$canEdit = $currentUser && in_array($currentUser['role'] ?? '', ['manager', 'admin'], true);
?>
<nav class="breadcrumb"><a href="/">Accueil</a> &rsaquo; <a href="/voyages">Voyages</a> &rsaquo; #<?= htmlspecialchars((string)$product['id']) ?></nav>
<div class="page-head">
    <div>
        <h1>Detail du voyage</h1>
        <p class="muted">Informations du voyage et de la ligne.</p>
    </div>
    <div class="actions-row">
        <a class="btn btn-secondary" href="/voyages">Retour a la liste</a>
        <?php if ($canEdit): ?>
            <a class="btn" href="/voyages/<?= urlencode((string)$product['id']) ?>/modifier">Modifier</a>
            <a class="btn btn-danger" href="/voyages/<?= urlencode((string)$product['id']) ?>/supprimer">Supprimer</a>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/_flash.php'; ?>

<div class="card">
    <ul class="meta">
        <li><strong>ID :</strong> <?= htmlspecialchars((string)$product['id']) ?></li>
        <li><strong>Ligne :</strong> <?= htmlspecialchars($product['line_name']) ?></li>
        <li><strong>Trajet :</strong> <?= htmlspecialchars($product['departure_city'] . ' -> ' . $product['arrival_city']) ?></li>
        <li><strong>Date/heure de depart :</strong> <?= htmlspecialchars($product['departure_time']) ?></li>
        <li><strong>Prix (Ar) :</strong> <?= htmlspecialchars((string)$product['price_ariary']) ?></li>
        <li><strong>Places totales :</strong> <?= htmlspecialchars((string)$product['seats_total']) ?></li>
        <li><strong>Places restantes :</strong> <?= htmlspecialchars((string)($product['seats_available'] ?? $product['seats_total'])) ?></li>
        <li><strong>Cree le :</strong> <?= htmlspecialchars($product['created_at']) ?></li>
    </ul>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
