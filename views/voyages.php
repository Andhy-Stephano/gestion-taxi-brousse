<?php
$title = $title ?? 'Voyages';
require __DIR__ . '/partials/header.php';
$currentUser = $_SESSION['user'] ?? null;
$canEdit = $currentUser && in_array($currentUser['role'] ?? '', ['manager', 'admin'], true);
?>
<div class="page-head">
    <div>
        <h1>Voyages</h1>
        <p class="muted">Liste des voyages disponibles.</p>
    </div>
    <div>
        <?php if ($canEdit): ?>
            <a class="btn" href="/voyages/nouveau">Nouveau voyage</a>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/_flash.php'; ?>

<?php if (($stockFilter ?? '') === 'low'): ?>
    <div class="card">
        <p><strong>Alerte stock bas :</strong> voyages a venir dont les places restantes sont inferieures ou egales au seuil.</p>
        <p><a href="/voyages">Voir tous les voyages</a></p>
    </div>
<?php endif; ?>

<?php if (empty($products)): ?>
    <div class="empty">
        Aucun voyage prevu.
        <span class="muted">Les gestionnaires peuvent en ajouter avec le bouton "Nouveau voyage".</span>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Ligne</th>
                    <th>Trajet</th>
                    <th>Depart</th>
                    <th>Prix (Ar)</th>
                    <th>Places</th>
                    <th>Restantes</th>
                    <th>Seuil</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $p): ?>
                    <tr>
                        <td><?= htmlspecialchars($p['line_name']) ?></td>
                        <td><?= htmlspecialchars($p['departure_city'] . ' -> ' . $p['arrival_city']) ?></td>
                        <td><?= htmlspecialchars($p['departure_time']) ?></td>
                        <td><?= htmlspecialchars((string)$p['price_ariary']) ?></td>
                        <td><?= htmlspecialchars((string)$p['seats_total']) ?></td>
                        <td><?= htmlspecialchars((string)($p['seats_left'] ?? '')) ?></td>
                        <td><?= htmlspecialchars((string)($p['low_stock_threshold'] ?? '5')) ?></td>
                        <td class="table-actions">
                            <a href="/voyages/<?= urlencode((string)$p['id']) ?>">Voir</a>
                            <?php if ($canEdit): ?>
                                <a href="/voyages/<?= urlencode((string)$p['id']) ?>/modifier">Modifier</a>
                                <a class="danger-link" href="/voyages/<?= urlencode((string)$p['id']) ?>/supprimer">Supprimer</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
