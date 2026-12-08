<?php
// views/_flash.php
// Affiche le message flash s'il existe.
$flash = get_flash(); // lit le message puis le supprime de la session
?>

<?php if ($flash): ?>
    <?php
    // On choisit une couleur simple selon le type de message.
    $color = ($flash['type'] === 'success') ? '#1b7f3a' : '#b00020';
    $bg = ($flash['type'] === 'success') ? '#e9f7ef' : '#fdecec';
    ?>
    <div style="padding:10px; margin:10px 0; border:1px solid <?= htmlspecialchars($color) ?>; background:<?= htmlspecialchars($bg) ?>; color:<?= htmlspecialchars($color) ?>;">
        <?= htmlspecialchars($flash['message']) ?>
    </div>
<?php endif; ?>
