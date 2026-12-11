<?php
$title = $title ?? 'Fiche passager';
require __DIR__ . '/partials/header.php';
$currentUser = $_SESSION['user'] ?? null;
$isAdmin = ($currentUser['role'] ?? '') === 'admin';
?>
<div class="page-head">
    <div>
        <p class="muted"><a href="/">Accueil</a> / <a href="/passagers">Passagers</a> / Fiche passager</p>
        <h1>Fiche passager</h1>
        <p class="muted">Informations et reservations du passager.</p>
    </div>
    <div class="actions-row">
        <a class="btn btn-secondary" href="/passagers">Retour</a>
        <a class="btn" href="/passagers/<?= urlencode((string)$customer['id']) ?>/modifier">Modifier</a>
        <a class="btn btn-danger" href="/passagers/<?= urlencode((string)$customer['id']) ?>/supprimer">Supprimer</a>
        <?php if ($isAdmin): ?>
            <a class="btn btn-danger" href="/passagers/<?= urlencode((string)$customer['id']) ?>/supprimer-definitif">Supprimer définitivement</a>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/_flash.php'; ?>

<div class="card">
    <ul class="meta">
        <li><strong>ID :</strong> <?= htmlspecialchars((string)$customer['id']) ?></li>
        <li><strong>Nom :</strong> <?= htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']) ?></li>
        <li><strong>Telephone :</strong> <?= htmlspecialchars($customer['phone']) ?></li>
        <li><strong>Email :</strong> <?= htmlspecialchars($customer['email'] ?? '-') ?></li>
        <li><strong>Cree le :</strong> <?= htmlspecialchars($customer['created_at']) ?></li>
    </ul>
</div>

<h2>Reservations</h2>
<?php if (empty($reservations)): ?>
    <div class="empty">Aucune reservation pour ce passager.</div>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Reservation</th>
                    <th>Ligne</th>
                    <th>Depart</th>
                    <th>Places</th>
                    <th>Prix (Ar)</th>
                    <th>Statut</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reservations as $r): ?>
                    <tr>
                        <td>#<?= htmlspecialchars((string)$r['order_id']) ?></td>
                        <td><?= htmlspecialchars($r['line_name']) ?></td>
                        <td><?= htmlspecialchars($r['departure_time']) ?></td>
                        <td><?= htmlspecialchars((string)$r['seats_reserved']) ?></td>
                        <td><?= htmlspecialchars((string)$r['price_ariary']) ?></td>
                        <td><?= htmlspecialchars($r['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
