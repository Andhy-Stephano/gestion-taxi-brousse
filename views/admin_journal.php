<?php
$title = $title ?? 'Journal des actions';
require __DIR__ . '/partials/header.php';
?>
<nav class="breadcrumb"><a href="/">Accueil</a> &rsaquo; <a href="/admin">Admin</a> &rsaquo; Journal</nav>
<div class="page-head">
    <div>
        <h1>Journal des actions sensibles</h1>
        <p class="muted">Historique reserve a l'administrateur. Aucun mot de passe ni jeton n'est enregistre.</p>
    </div>
</div>

<?php require __DIR__ . '/_flash.php'; ?>

<div class="card">
    <form method="get" action="/admin/journal" class="filter-grid">
        <div>
            <label for="action">Action</label>
            <select id="action" name="action">
                <option value="">Toutes</option>
                <?php foreach ($actions as $a): ?>
                    <option value="<?= htmlspecialchars($a) ?>" <?= ($filters['action'] === $a) ? 'selected' : '' ?>><?= htmlspecialchars($a) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="utilisateur">Utilisateur (id)</label>
            <input type="number" id="utilisateur" name="utilisateur" value="<?= htmlspecialchars($filters['utilisateur']) ?>" min="1">
        </div>
        <div>
            <label for="date">Date</label>
            <input type="date" id="date" name="date" value="<?= htmlspecialchars($filters['date']) ?>">
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn">Filtrer</button>
            <a class="btn btn-secondary" href="/admin/journal">Reinitialiser</a>
        </div>
    </form>
</div>

<?php if (empty($logs)): ?>
    <p class="empty-state">Aucune action ne correspond. Essayez d'eliminer un filtre.</p>
<?php else: ?>
    <p class="muted"><?= (int)$total ?> action(s).</p>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Action</th>
                    <th>Utilisateur</th>
                    <th>Entite</th>
                    <th>Id</th>
                    <th>Details</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td><?= htmlspecialchars($log['created_at']) ?></td>
                        <td><?= htmlspecialchars($log['action']) ?></td>
                        <td><?= htmlspecialchars($log['user_name'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($log['entity'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($log['entity_id'] !== null ? (string)$log['entity_id'] : '-') ?></td>
                        <td><?= htmlspecialchars($log['details'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($log['ip'] ?? '-') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="pagination">
        <?php if ($page > 1): ?>
            <?php $q = http_build_query(array_merge($filters, ['page' => $page - 1])); ?>
            <a class="btn btn-secondary" href="/admin/journal?<?= htmlspecialchars($q) ?>">Precedent</a>
        <?php endif; ?>
        <span class="muted">Page <?= (int)$page ?> / <?= (int)$totalPages ?></span>
        <?php if ($page < $totalPages): ?>
            <?php $q = http_build_query(array_merge($filters, ['page' => $page + 1])); ?>
            <a class="btn btn-secondary" href="/admin/journal?<?= htmlspecialchars($q) ?>">Suivant</a>
        <?php endif; ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
