<?php
/**
 * Notifications (messages flash) : coin de l'écran, disparaissent seules (app.js),
 * à la place des grands encadrés d'alerte.
 */
$flashes = get_flashes();
$icons = ['success' => 'check-circle', 'error' => 'alert', 'info' => 'info'];
?>
<?php if ($flashes): ?>
    <div class="toasts" aria-live="polite">
        <?php foreach ($flashes as $f): ?>
            <div class="toast toast-<?= e($f['type']) ?>" role="status">
                <?= icon($icons[$f['type']] ?? 'info', 18) ?>
                <span><?= e($f['message']) ?></span>
                <button type="button" class="toast-close" aria-label="Fermer"><?= icon('x', 14) ?></button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
