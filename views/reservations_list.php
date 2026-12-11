<?php
$title = $title ?? 'Reservations';
require __DIR__ . '/partials/header.php';
?>
<div class="page-head">
    <div>
        <h1>Reservations</h1>
        <p class="muted">Rechercher et filtrer les reservations.</p>
    </div>
    <a class="btn" href="/reservations/nouveau">Nouvelle reservation</a>
</div>

<?php require __DIR__ . '/_flash.php'; ?>

<?php if (!empty($late)): ?>
    <div class="card">
        <p><strong>Alerte retard :</strong> reservations validees dont l'heure de depart du voyage est passee.</p>
        <p><a href="/reservations">Voir toutes les reservations</a></p>
    </div>
<?php endif; ?>

<form method="GET" action="/reservations" class="filters card">
    <div class="filter-grid">
        <div>
            <label for="q">Passager</label>
            <input type="text" id="q" name="q" value="<?= htmlspecialchars($q) ?>"
                   placeholder="Nom ou prenom" data-search-debounce>
        </div>
        <div>
            <label for="status">Statut</label>
            <select id="status" name="status">
                <option value="">Tous</option>
                <?php foreach (reservation_statuses() as $s): ?>
                    <option value="<?= htmlspecialchars($s) ?>" <?= $status === $s ? 'selected' : '' ?>>
                        <?= htmlspecialchars(reservation_status_label($s)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="date">Date</label>
            <input type="date" id="date" name="date" value="<?= htmlspecialchars($date) ?>">
        </div>
        <div>
            <label for="line">Ligne</label>
            <select id="line" name="line">
                <option value="">Toutes</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int)$cat['id'] ?>" <?= (string)$line === (string)$cat['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="sort">Trier par</label>
            <select id="sort" name="sort">
                <option value="date" <?= ($sort ?? 'date') === 'date' ? 'selected' : '' ?>>Date</option>
                <option value="passager" <?= ($sort ?? '') === 'passager' ? 'selected' : '' ?>>Passager</option>
                <option value="total" <?= ($sort ?? '') === 'total' ? 'selected' : '' ?>>Total</option>
                <option value="statut" <?= ($sort ?? '') === 'statut' ? 'selected' : '' ?>>Statut</option>
            </select>
        </div>
        <div>
            <label for="dir">Ordre</label>
            <select id="dir" name="dir">
                <option value="desc" <?= ($dir ?? 'desc') === 'desc' ? 'selected' : '' ?>>Descendant</option>
                <option value="asc" <?= ($dir ?? 'desc') === 'asc' ? 'selected' : '' ?>>Ascendant</option>
            </select>
        </div>
    </div>
    <?php if (!empty($late)): ?>
        <input type="hidden" name="late" value="1">
    <?php endif; ?>
    <div class="actions-row">
        <button type="submit" class="btn">Filtrer</button>
        <a class="btn btn-secondary" href="/reservations">Reinitialiser</a>
    </div>
</form>

<?php if (empty($reservations)): ?>
    <div class="empty">
        Aucune reservation ne correspond a votre recherche.
        <span class="muted">Essayez un autre nom, un autre statut ou effacez les filtres.</span>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Date</th>
                    <th>Passager</th>
                    <th>Lignes</th>
                    <th>Total (Ar)</th>
                    <th>Statut</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reservations as $r): ?>
                    <tr>
                        <td><?= htmlspecialchars((string)$r['id']) ?></td>
                        <td><?= htmlspecialchars($r['order_date']) ?></td>
                        <td><?= htmlspecialchars($r['first_name'] . ' ' . $r['last_name']) ?><br><span class="muted"><?= htmlspecialchars($r['phone']) ?></span></td>
                        <td><?= htmlspecialchars((string)$r['lines_count']) ?></td>
                        <td><?= htmlspecialchars((string)$r['total']) ?></td>
                        <td><span class="badge badge-<?= htmlspecialchars($r['status']) ?>"><?= htmlspecialchars(reservation_status_label($r['status'])) ?></span></td>
                        <td><a href="/reservations/<?= urlencode((string)$r['id']) ?>">Voir</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
