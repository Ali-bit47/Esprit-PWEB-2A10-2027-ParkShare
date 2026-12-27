<?php
// Menu du module, sous la barre du site. Attend $admin et $page.
$liens = $admin
    ? [['index.php?page=gestion', 'Événements', !in_array($page, ['courriels', 'form'], true)], ['index.php?page=courriels', 'E-mails', $page === 'courriels']]
    : [['index.php?page=evenements', 'Explorer', in_array($page, ['evenements', 'detail'], true)],
        ['index.php?page=reservations', 'Mes réservations', in_array($page, ['reservations', 'changer-places'], true)],
        ['index.php?page=mes-propositions', 'Mes propositions', in_array($page, ['mes-propositions', 'revision'], true)]];
?>
<div class="module-barre">
  <div class="module-barre-contenu">
    <nav aria-label="Menu des événements">
      <?php foreach ($liens as [$adresse, $libelle, $actif]): ?>
        <a href="<?= e($adresse) ?>" <?= $actif ? 'aria-current="page"' : '' ?>><?= e($libelle) ?></a>
      <?php endforeach ?>
      <?php if (!$admin && $page === 'detail'): ?><button type="button" class="module-aide" data-aide-reservation hidden>Comment ça marche ?</button><?php endif ?>
    </nav>
  </div>
</div>
