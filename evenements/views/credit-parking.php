<small class="parking-credit">
  <?= e($visuel['legende']) ?>
  <?php if ($visuel['source']): ?>
    · <a href="<?= e($visuel['source']) ?>"><?= e($visuel['credit']) ?></a>
    · <a href="<?= e($visuel['licence']) ?>">Licence</a>
  <?php endif ?>
</small>
