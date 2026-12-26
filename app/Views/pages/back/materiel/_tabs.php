<?php
/**
 * pages/back/materiel/_tabs.php — onglets Matériel / Catégories (en haut des pages du module).
 * Attend : $tab ('materiel' | 'categories')
 */
?>
<div class="chips-stats" role="navigation" aria-label="Sections du module Matériel">
    <a class="btn btn-sm <?= $tab === 'materiel' ? 'btn-primary' : '' ?>" href="<?= url('admin_materiel') ?>"><?= icon('box') ?> Matériel</a>
    <a class="btn btn-sm <?= $tab === 'categories' ? 'btn-primary' : '' ?>" href="<?= url('admin_categories') ?>"><?= icon('settings') ?> Catégories</a>
</div>
