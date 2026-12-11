<?php
$title = $title ?? 'Passagers';
require __DIR__ . '/partials/header.php';
?>
<div class="page-head">
    <div>
        <h1>Liste des passagers</h1>
        <p class="muted">Gestion des passagers de la cooperative.</p>
    </div>
    <a class="btn" href="/passagers/nouveau">Nouveau passager</a>
</div>

<?php require __DIR__ . '/_flash.php'; ?>

<?php if (empty($customers)): ?>
    <div class="empty">
        Aucun passager pour le moment.
        <span class="muted">Utilisez le bouton "Nouveau passager" pour creer la premiere fiche.</span>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nom</th>
                    <th>Telephone</th>
                    <th>Email</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($customers as $c): ?>
                    <tr>
                        <td><?= htmlspecialchars((string)$c['id']) ?></td>
                        <td><?= htmlspecialchars($c['first_name'] . ' ' . $c['last_name']) ?></td>
                        <td><?= htmlspecialchars($c['phone']) ?></td>
                        <td><?= htmlspecialchars($c['email'] ?? '') ?></td>
                        <td><a href="/passagers/<?= urlencode((string)$c['id']) ?>">Voir</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="actions-row" style="margin-top:14px;">
        <?php if ($page > 1): ?>
            <a class="btn btn-secondary" href="/passagers?page=<?= $page - 1 ?>">Precedent</a>
        <?php endif; ?>
        <span class="muted">Page <?= $page ?> / <?= $totalPages ?></span>
        <?php if ($page < $totalPages): ?>
            <a class="btn btn-secondary" href="/passagers?page=<?= $page + 1 ?>">Suivant</a>
        <?php endif; ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
