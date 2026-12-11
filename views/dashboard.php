<?php
$title = $title ?? 'Tableau de bord';
require __DIR__ . '/partials/header.php';
?>
<div class="page-head">
    <div>
        <h1>Tableau de bord</h1>
        <p class="muted">Chiffre d'affaires et reservations.</p>
    </div>
</div>

<?php require __DIR__ . '/_flash.php'; ?>

<div class="actions-row">
    <span class="muted">Periode :</span>
    <a class="btn <?= $period === 'today' ? '' : 'btn-secondary' ?>" href="/tableau-bord?periode=today">Aujourd'hui</a>
    <a class="btn <?= $period === '7' ? '' : 'btn-secondary' ?>" href="/tableau-bord?periode=7">7 jours</a>
    <a class="btn <?= $period === '30' ? '' : 'btn-secondary' ?>" href="/tableau-bord?periode=30">30 jours</a>
</div>

<div class="kpi-grid">
    <div class="card kpi">
        <span class="kpi-label">Chiffre d'affaires</span>
        <span class="kpi-value"><?= htmlspecialchars((string)$revenue) ?> Ar</span>
        <span class="muted">Statuts validee + livree, hors supprimees.</span>
    </div>
    <div class="card kpi">
        <span class="kpi-label">Reservations du jour</span>
        <span class="kpi-value"><?= htmlspecialchars((string)$ordersToday) ?></span>
    </div>
    <div class="card kpi">
        <span class="kpi-label">En attente (brouillon)</span>
        <span class="kpi-value"><?= htmlspecialchars((string)$pending) ?></span>
    </div>
</div>

<?php if (isset($notificationsEnabled) && !$notificationsEnabled): ?>
    <div class="card">
        <p class="muted">Les alertes sont desactivees dans vos parametres.</p>
    </div>
<?php else: ?>
    <div class="card">
        <h2>Alertes</h2>
        <div class="kpi-grid">
            <div class="card kpi">
                <span class="kpi-label"><span aria-hidden="true">[!]</span> Stock bas (voyages a venir)</span>
                <span class="kpi-value"><?= htmlspecialchars((string)($lowStockCount ?? 0)) ?></span>
                <p class="muted">Places restantes inferieures ou egales au seuil du voyage.</p>
                <p><a href="/voyages?stock=low">Voir les voyages concernes</a></p>
            </div>
            <div class="card kpi">
                <span class="kpi-label"><span aria-hidden="true">[!]</span> Reservations en retard</span>
                <span class="kpi-value"><?= htmlspecialchars((string)($lateCount ?? 0)) ?></span>
                <p class="muted">Reservations validees dont l'heure de depart est passee.</p>
                <p><a href="/reservations?late=1&status=validated">Voir les reservations en retard</a></p>
            </div>
        </div>

        <?php if (!empty($lowStockProducts)): ?>
            <h3>Detail stock bas</h3>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Voyage</th><th>Depart</th><th>Places restantes</th><th>Seuil</th></tr></thead>
                    <tbody>
                    <?php foreach ($lowStockProducts as $p): ?>
                        <tr>
                            <td><?= htmlspecialchars($p['line_name']) ?></td>
                            <td><?= htmlspecialchars($p['departure_time']) ?></td>
                            <td><?= htmlspecialchars((string)$p['seats_left']) ?></td>
                            <td><?= htmlspecialchars((string)$p['low_stock_threshold']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <?php if (!empty($lateOrders)): ?>
            <h3>Detail reservations en retard</h3>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>#</th><th>Passager</th><th>Date reservation</th><th>Depart du voyage</th></tr></thead>
                    <tbody>
                    <?php foreach ($lateOrders as $o): ?>
                        <tr>
                            <td><a href="/reservations/<?= (int)$o['id'] ?>">#<?= (int)$o['id'] ?></a></td>
                            <td><?= htmlspecialchars($o['first_name'] . ' ' . $o['last_name']) ?></td>
                            <td><?= htmlspecialchars($o['order_date']) ?></td>
                            <td><?= htmlspecialchars($o['departure_time']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="card">
    <h2>Evolution du chiffre d'affaires</h2>
    <div class="chart-wrap">
        <canvas id="revenueChart" aria-label="Evolution du chiffre d'affaires" role="img"></canvas>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    (function () {
        const ctx = document.getElementById('revenueChart');
        if (!ctx || typeof Chart === 'undefined') return;
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?= $labels ?>,
                datasets: [{
                    label: "Chiffre d'affaires (Ar)",
                    data: <?= $values ?>,
                    borderColor: '#0b5cad',
                    backgroundColor: 'rgba(11,92,173,0.15)',
                    fill: true,
                    tension: 0.3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { y: { beginAtZero: true } }
            }
        });
    })();
</script>
<?php require __DIR__ . '/partials/footer.php'; ?>
