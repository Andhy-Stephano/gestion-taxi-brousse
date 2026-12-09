<?php
// views/home.php
$title = $title ?? 'Accueil';
require __DIR__ . '/partials/header.php';
?>
<div class="page-head">
    <div>
        <h1>Bienvenue a la cooperative taxi-brousse</h1>
        <p class="muted">Application de gestion des passagers, voyages et reservations.</p>
    </div>
</div>

<?php require __DIR__ . '/_flash.php'; ?>

<div class="card">
    <?php if ($currentUser): ?>
        <p>Bonjour <strong><?= htmlspecialchars($currentUser['name']) ?></strong>.</p>
        <p class="muted">Role : <?= htmlspecialchars($currentUser['role']) ?></p>
        <div class="actions-row">
            <a class="btn" href="/passagers">Voir les passagers</a>
            <a class="btn btn-secondary" href="/voyages">Voir les voyages</a>
        </div>
    <?php else: ?>
        <p>Connectez-vous pour acceder a la gestion.</p>
        <div class="actions-row">
            <a class="btn" href="/connexion">Se connecter</a>
            <a class="btn btn-secondary" href="/inscription">Creer un compte</a>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
