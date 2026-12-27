<?php if (!empty($creditEvenement['source'])): ?>
  <small class="credit-photo-evenement">
    <a href="<?= e($creditEvenement['source']) ?>" target="_blank" rel="noopener noreferrer"><?= e(($creditEvenement['auteur'] ?? '') ?: 'Wikimedia Commons') ?></a>
    <?php if (!empty($creditEvenement['licence_url'])): ?>
      · <a href="<?= e($creditEvenement['licence_url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($creditEvenement['licence']) ?></a>
    <?php elseif (!empty($creditEvenement['licence'])): ?> · <?= e($creditEvenement['licence']) ?><?php endif ?>
  </small>
<?php endif ?>
