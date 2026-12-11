<?php
$title = $title ?? 'Utilisateurs';
require __DIR__ . '/partials/header.php';
?>
<div class="page-head">
    <div>
        <p class="muted"><a href="/admin">Administration</a> / Utilisateurs</p>
        <h1>Utilisateurs</h1>
        <p class="muted">Changer le role d'un compte. Chaque changement est journalise.</p>
    </div>
</div>

<?php require __DIR__ . '/_flash.php'; ?>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Nom</th>
                <th>Email</th>
                <th>Role actuel</th>
                <th>Nouveau role</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= htmlspecialchars($u['name']) ?></td>
                    <td><?= htmlspecialchars($u['email']) ?></td>
                    <td><?= htmlspecialchars($u['role']) ?></td>
                    <td>
                        <form method="POST" action="/admin/utilisateurs/<?= (int)$u['id'] ?>/role" style="display:flex;gap:8px;align-items:center;">
                            <input type="hidden" name="form_token" value="<?= htmlspecialchars($formToken) ?>">
                            <select name="role">
                                <?php foreach (['user', 'manager', 'admin'] as $r): ?>
                                    <option value="<?= $r ?>" <?= $u['role'] === $r ? 'selected' : '' ?>><?= $r ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-secondary">Enregistrer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
