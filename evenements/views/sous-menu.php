<?php
// Menu du module, sous la barre du site. Attend $admin, $page, $profil et $jeton.
$liens = $admin
    ? [['index.php', 'Événements', !in_array($page, ['courriels', 'form'], true)], ['index.php?page=courriels', 'E-mails', $page === 'courriels']]
    : [['index.php?page=evenements', 'Explorer', $page === 'evenements'],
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
    <form method="post" action="index.php" class="profil">
      <?php champsAction('profil', 0, $jeton) ?>
      <label for="profil">Profil de démo</label>
      <select id="profil" name="profil">
        <?php foreach (peutGererEvenements() ? ['Admin', 'Amina', 'Youssef'] : ['Amina', 'Youssef'] as $nom): ?>
          <option <?= $nom === $profil ? 'selected' : '' ?>><?= e($nom) ?></option>
        <?php endforeach ?>
      </select>
      <button class="secondaire">Changer</button>
    </form>
    <?php if (!$admin && $page !== 'proposer'): ?><a class="bouton module-creer" href="index.php?page=proposer">+ Proposer</a><?php endif ?>
  </div>
</div>
