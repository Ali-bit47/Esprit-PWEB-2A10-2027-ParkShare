<?php
$optionsProposition = $saisie + (json_decode($event['options_publiques'] ?? '{}', true) ?: []);
$publicProposition = $optionsProposition['public_evenement'] ?? '';
if ($publicProposition === 'enfants') $publicProposition = 'familles'; // ancien choix
?>
<label>Public
  <select name="public_evenement">
    <option value="">Choisir le public</option>
    <?php foreach (['tout-public'=>'Tout public', 'familles'=>'Famille', 'adultes'=>'Adultes'] as $code => $libelle): ?>
      <option value="<?= e($code) ?>" <?= $publicProposition === $code ? 'selected' : '' ?>><?= e($libelle) ?></option>
    <?php endforeach ?>
  </select>
</label>
