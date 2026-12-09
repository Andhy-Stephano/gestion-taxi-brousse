<?php
// views/_flash.php
$flash = get_flash();
?>
<?php if ($flash): ?>
    <div class="alert <?= $flash['type'] === 'success' ? 'alert-success' : 'alert-error' ?>">
        <?= htmlspecialchars($flash['message']) ?>
    </div>
<?php endif; ?>
