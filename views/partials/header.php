<?php
// views/partials/header.php
// $title doit etre defini par la page qui inclut ce fichier.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
$currentUser = $_SESSION['user'] ?? null;
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

function nav_active(string $path, string $currentPath): string
{
    if ($path === '/') {
        return $currentPath === '/' ? ' class="active"' : '';
    }
    return str_starts_with($currentPath, $path) ? ' class="active"' : '';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'Taxi-brousse') ?> - Taxi-brousse</title>
    <link rel="stylesheet" href="/public/css/app.css">
</head>
<body>
<header class="topbar">
    <div class="brand"><a href="/">Taxi-brousse</a></div>
    <div class="user-info">
        <?php if ($currentUser): ?>
            Connecte : <?= htmlspecialchars($currentUser['name']) ?> (<?= htmlspecialchars($currentUser['role']) ?>)
        <?php else: ?>
            Cooperative de transport
        <?php endif; ?>
    </div>
</header>
<nav class="menu">
    <a href="/"<?= nav_active('/', $currentPath) ?>>Accueil</a>
    <a href="/voyages"<?= nav_active('/voyages', $currentPath) ?>>Voyages</a>
    <a href="/reservations"<?= nav_active('/reservations', $currentPath) ?>>Reservations</a>
    <a href="/passagers"<?= nav_active('/passagers', $currentPath) ?>>Passagers</a>
    <span class="spacer"></span>
    <?php if ($currentUser): ?>
        <?php if (in_array($currentUser['role'], ['manager', 'admin'], true)): ?>
            <a href="/tableau-bord"<?= nav_active('/tableau-bord', $currentPath) ?>>Tableau de bord</a>
            <a href="/gestion"<?= nav_active('/gestion', $currentPath) ?>>Gestion</a>
        <?php endif; ?>
        <?php if ($currentUser['role'] === 'admin'): ?>
            <a href="/admin"<?= nav_active('/admin', $currentPath) ?>>Admin</a>
        <?php endif; ?>
        <a href="/profil"<?= nav_active('/profil', $currentPath) ?>>Profil</a>
        <form method="POST" action="/deconnexion">
            <button type="submit" class="linklike">Se deconnecter</button>
        </form>
    <?php else: ?>
        <a href="/connexion"<?= nav_active('/connexion', $currentPath) ?>>Connexion</a>
        <a href="/inscription"<?= nav_active('/inscription', $currentPath) ?>>Inscription</a>
    <?php endif; ?>
</nav>
<main class="container">
