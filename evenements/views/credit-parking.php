<?php if ($visuel['source']): ?>
<small class="parking-credit">
  <?= e($visuel['legende']) ?>
  · <a href="<?= e($visuel['source']) ?>"><?= e($visuel['credit']) ?></a>
  · <a href="<?= e($visuel['licence']) ?>">Licence</a>
</small>
<?php endif ?>
