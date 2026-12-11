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

<?php if (empty($products)): ?>
    <div class="empty">Aucun voyage prevu.</div>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Ligne</th>
                    <th>Depart</th>
                    <th>Prix (Ar)</th>
                    <th>Places</th>
                    <?php if ($canEdit): ?><th>Action</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $p): ?>
                    <tr>
                        <td><?= htmlspecialchars($p['line_name']) ?></td>
                        <td><?= htmlspecialchars($p['departure_time']) ?></td>
                        <td><?= htmlspecialchars((string)$p['price_ariary']) ?></td>
                        <td><?= htmlspecialchars((string)$p['seats_total']) ?></td>
                        <?php if ($canEdit): ?>
                            <td><a class="btn secondary" href="/voyages/<?= urlencode((string)$p['id']) ?>/modifier">Modifier</a></td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
