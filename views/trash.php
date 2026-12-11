<?php
$title = $title ?? 'Corbeille';
require __DIR__ . '/partials/header.php';
$isAdmin = (($_SESSION['user']['role'] ?? '') === 'admin');
?>
<div class="page-head">
    <div>
        <p class="muted"><a href="/">Accueil</a> / Corbeille</p>
        <h1>Corbeille</h1>
        <p class="muted">Éléments supprimés (suppression logique). Vous pouvez les restaurer.</p>
    </div>
</div>

<?php require __DIR__ . '/_flash.php'; ?>

<div class="card">
    <p><strong>Règle appliquée pour la restauration :</strong> on restaure seulement l'élément choisi (pas de restauration en cascade automatique). Si un élément lié a aussi été supprimé, il faut le restaurer séparément.</p>
</div>

<h2>Passagers supprimés</h2>
<?php if (empty($customers)): ?>
    <p class="muted">Aucun passager dans la corbeille.</p>
<?php else: ?>
    <table class="table">
        <thead><tr><th>ID</th><th>Nom</th><th>Téléphone</th><th>Supprimé le</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach ($customers as $c): ?>
            <tr>
                <td><?= htmlspecialchars((string)$c['id']) ?></td>
                <td><?= htmlspecialchars($c['first_name'] . ' ' . $c['last_name']) ?></td>
                <td><?= htmlspecialchars($c['phone']) ?></td>
                <td><?= htmlspecialchars((string)$c['deleted_at']) ?></td>
                <td>
                    <form method="POST" action="/corbeille/restaurer" style="display:inline">
                        <input type="hidden" name="form_token" value="<?= htmlspecialchars($formToken) ?>">
                        <input type="hidden" name="type" value="customer">
                        <input type="hidden" name="id" value="<?= htmlspecialchars((string)$c['id']) ?>">
                        <button class="btn" type="submit">Restaurer</button>
                    </form>
                    <?php if ($isAdmin): ?>
                        <form method="POST" action="/corbeille/supprimer-definitif" style="display:inline" onsubmit="return confirm('Supprimer definitivement ce passager ? Cette action est irreversible.');">
                            <input type="hidden" name="form_token" value="<?= htmlspecialchars($formToken) ?>">
                            <input type="hidden" name="type" value="customer">
                            <input type="hidden" name="id" value="<?= htmlspecialchars((string)$c['id']) ?>">
                            <button class="btn btn-danger" type="submit">Supprimer definitivement</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<h2>Voyages supprimés</h2>
<?php if (empty($products)): ?>
    <p class="muted">Aucun voyage dans la corbeille.</p>
<?php else: ?>
    <table class="table">
        <thead><tr><th>ID</th><th>Ligne</th><th>Départ</th><th>Supprimé le</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach ($products as $p): ?>
            <tr>
                <td><?= htmlspecialchars((string)$p['id']) ?></td>
                <td><?= htmlspecialchars($p['line_name'] ?? '') ?></td>
                <td><?= htmlspecialchars((string)$p['departure_time']) ?></td>
                <td><?= htmlspecialchars((string)$p['deleted_at']) ?></td>
                <td>
                    <form method="POST" action="/corbeille/restaurer" style="display:inline">
                        <input type="hidden" name="form_token" value="<?= htmlspecialchars($formToken) ?>">
                        <input type="hidden" name="type" value="product">
                        <input type="hidden" name="id" value="<?= htmlspecialchars((string)$p['id']) ?>">
                        <button class="btn" type="submit">Restaurer</button>
                    </form>
                    <?php if ($isAdmin): ?>
                        <form method="POST" action="/corbeille/supprimer-definitif" style="display:inline" onsubmit="return confirm('Supprimer definitivement ce voyage ? Cette action est irreversible.');">
                            <input type="hidden" name="form_token" value="<?= htmlspecialchars($formToken) ?>">
                            <input type="hidden" name="type" value="product">
                            <input type="hidden" name="id" value="<?= htmlspecialchars((string)$p['id']) ?>">
                            <button class="btn btn-danger" type="submit">Supprimer definitivement</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<h2>Réservations supprimées</h2>
<?php if (empty($orders)): ?>
    <p class="muted">Aucune réservation dans la corbeille.</p>
<?php else: ?>
    <table class="table">
        <thead><tr><th>ID</th><th>Passager</th><th>Date</th><th>Statut</th><th>Supprimé le</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach ($orders as $o): ?>
            <tr>
                <td><?= htmlspecialchars((string)$o['id']) ?></td>
                <td><?= htmlspecialchars(($o['first_name'] ?? '') . ' ' . ($o['last_name'] ?? '')) ?></td>
                <td><?= htmlspecialchars((string)($o['order_date'] ?? '')) ?></td>
                <td><?= htmlspecialchars((string)($o['status'] ?? '')) ?></td>
                <td><?= htmlspecialchars((string)$o['deleted_at']) ?></td>
                <td>
                    <form method="POST" action="/corbeille/restaurer" style="display:inline">
                        <input type="hidden" name="form_token" value="<?= htmlspecialchars($formToken) ?>">
                        <input type="hidden" name="type" value="order">
                        <input type="hidden" name="id" value="<?= htmlspecialchars((string)$o['id']) ?>">
                        <button class="btn" type="submit">Restaurer</button>
                    </form>
                    <?php if ($isAdmin): ?>
                        <form method="POST" action="/corbeille/supprimer-definitif" style="display:inline" onsubmit="return confirm('Supprimer definitivement cette reservation ? Cette action est irreversible.');">
                            <input type="hidden" name="form_token" value="<?= htmlspecialchars($formToken) ?>">
                            <input type="hidden" name="type" value="order">
                            <input type="hidden" name="id" value="<?= htmlspecialchars((string)$o['id']) ?>">
                            <button class="btn btn-danger" type="submit">Supprimer definitivement</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<div class="card" style="margin-top:16px;">
    <p><strong>Pagination :</strong> page <?= htmlspecialchars((string)$page) ?> / <?= htmlspecialchars((string)$totalPages) ?></p>
    <div class="actions-row">
        <?php if ($page > 1): ?>
            <a class="btn secondary" href="/corbeille?page=<?= $page - 1 ?>">Page précédente</a>
        <?php endif; ?>
        <?php if ($page < $totalPages): ?>
            <a class="btn secondary" href="/corbeille?page=<?= $page + 1 ?>">Page suivante</a>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
