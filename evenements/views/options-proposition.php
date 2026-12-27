<?php
$optionsProposition = $saisie + (json_decode($event['options_publiques'] ?? '{}', true) ?: []);
$publicProposition = $optionsProposition['public_evenement'] ?? '';
?>
<label>Public
  <select name="public_evenement">
    <option value="">Choisir le public</option>
    <?php foreach (['tout-public'=>'Tout public', 'enfants'=>'Enfants', 'adultes'=>'Adultes'] as $code => $libelle): ?>
      <option value="<?= e($code) ?>" <?= $publicProposition === $code ? 'selected' : '' ?>><?= e($libelle) ?></option>
    <?php endforeach ?>
    <?php if ($publicProposition === 'familles'): ?><option value="familles" selected>En famille</option><?php endif ?>
  </select>
</label>
