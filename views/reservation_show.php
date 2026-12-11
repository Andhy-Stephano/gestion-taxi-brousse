<?php
$title = $title ?? 'Reservation';
require __DIR__ . '/partials/header.php';
?>
<nav class="breadcrumb"><a href="/">Accueil</a> &rsaquo; <a href="/reservations">Reservations</a> &rsaquo; #<?= htmlspecialchars((string)$order['id']) ?></nav>
<div class="page-head">
    <div>
        <h1>Reservation #<?= htmlspecialchars((string)$order['id']) ?></h1>
        <p class="muted">Detail de la reservation et de ses lignes.</p>
    </div>
    <a class="btn btn-secondary" href="/reservations">Retour</a>
</div>

<?php require __DIR__ . '/_flash.php'; ?>

<div class="card">
    <ul class="meta">
        <li><strong>Date :</strong> <?= htmlspecialchars($order['order_date']) ?></li>
        <li><strong>Passager :</strong> <?= htmlspecialchars($order['first_name'] . ' ' . $order['last_name']) ?> (<?= htmlspecialchars($order['phone']) ?>)</li>
        <li><strong>Email :</strong> <?= htmlspecialchars($order['email'] ?? '-') ?></li>
        <li><strong>Statut :</strong> <span class="badge badge-<?= htmlspecialchars($order['status']) ?>"><?= htmlspecialchars(reservation_status_label($order['status'])) ?></span></li>
        <li><strong>Total :</strong> <?= htmlspecialchars((string)$order['total']) ?> Ar</li>
    </ul>
    <?php if (!empty($allowedStatuses) && in_array($_SESSION['user']['role'] ?? '', ['manager', 'admin'], true)): ?>
        <form method="POST" action="/reservations/<?= (int)$order['id'] ?>/statut" class="inline-form" style="margin-top:12px;display:flex;gap:8px;align-items:end;flex-wrap:wrap;">
            <input type="hidden" name="form_token" value="<?= htmlspecialchars($formToken ?? '') ?>">
            <div>
                <label for="status">Changer le statut</label>
                <select id="status" name="status">
                    <?php foreach ($allowedStatuses as $s): ?>
                        <option value="<?= htmlspecialchars($s) ?>"><?= htmlspecialchars(reservation_status_label($s)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn">Mettre a jour</button>
        </form>
    <?php endif; ?>
</div>

<h2>Lignes</h2>
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Ligne</th>
                <th>Depart</th>
                <th>Places</th>
                <th>Prix unitaire (Ar)</th>
                <th>Sous-total (Ar)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($lines as $l): ?>
                <tr>
                    <td><?= htmlspecialchars($l['line_name']) ?></td>
                    <td><?= htmlspecialchars($l['departure_time']) ?></td>
                    <td><?= htmlspecialchars((string)$l['seats_reserved']) ?></td>
                    <td><?= htmlspecialchars((string)$l['unit_price_ariary']) ?></td>
                    <td><?= htmlspecialchars((string)((int)$l['seats_reserved'] * (int)$l['unit_price_ariary'])) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
