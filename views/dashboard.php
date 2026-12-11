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
