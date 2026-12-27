<?php
$exemple = lettreCourriel($typeCourriel, exempleCourriel($typeCourriel), 'exemple@exemple.com');
$libellesCourriel = array_merge(...array_values(typesCourriel()));
?>
<h1>E-mails</h1>
<p class="courriels-intro">Voici tous les messages envoyés par ParkShare, avec des informations d’exemple. «&nbsp;M’envoyer un exemple&nbsp;» écrit seulement à votre compte Gmail connecté.</p>
<div class="courriels">
  <nav class="courriels-types" aria-label="Types d’e-mails">
    <?php foreach (typesCourriel() as $groupe => $types): ?>
      <section>
        <h2><?= e($groupe) ?></h2>
        <ul>
          <?php foreach ($types as $code => [$nom]): ?>
            <li><a href="?page=courriels&amp;type=<?= e($code) ?>" <?= $code === $typeCourriel ? 'aria-current="page"' : '' ?>><?= e($nom) ?></a></li>
          <?php endforeach ?>
        </ul>
      </section>
    <?php endforeach ?>
  </nav>
  <form class="courriels-choix" method="get">
    <input type="hidden" name="page" value="courriels">
    <label for="courriel-type">Type d’e-mail</label>
    <div>
      <select id="courriel-type" name="type">
        <?php foreach (typesCourriel() as $groupe => $types): ?>
          <optgroup label="<?= e($groupe) ?>">
            <?php foreach ($types as $code => [$nom]): ?><option value="<?= e($code) ?>" <?= $code === $typeCourriel ? 'selected' : '' ?>><?= e($nom) ?></option><?php endforeach ?>
          </optgroup>
        <?php endforeach ?>
      </select>
      <button class="secondaire">Voir</button>
    </div>
  </form>
  <section class="courriel-vue" aria-labelledby="courriel-objet">
    <div class="courriel-entete">
      <div>
        <h2 id="courriel-objet"><?= e($exemple['subject']) ?></h2>
        <p><?= e($libellesCourriel[$typeCourriel][1]) ?>.</p>
      </div>
      <form method="post" onsubmit="this.querySelector('button').disabled=true">
        <?php champsAction('courriel-test', 0, $jeton) ?>
        <input type="hidden" name="type" value="<?= e($typeCourriel) ?>">
        <button>M’envoyer un exemple</button>
      </form>
    </div>
    <iframe class="courriel-cadre" sandbox="" title="Aperçu de l’e-mail" srcdoc="<?= e($exemple['html']) ?>"></iframe>
  </section>
</div>
<section class="courriels-envois">
  <h2>Derniers envois</h2>
  <?php if (!$historiqueCourriels): ?>
    <p>Aucun message pour le moment. Les confirmations de réservation sont suivies à part.</p>
  <?php else: ?>
  <div class="tableau" role="region" aria-label="Derniers envois" tabindex="0">
    <table>
      <thead><tr><th scope="col">Message</th><th scope="col">Destinataire</th><th scope="col">Date</th><th scope="col">État</th></tr></thead>
      <tbody>
      <?php foreach ($historiqueCourriels as $envoi): ?>
        <tr>
          <td><?= e($libellesCourriel[$envoi['type']][0] ?? $envoi['type']) ?></td>
          <td><?= $envoi['destinataire'] === '@admin' ? 'Votre compte Gmail' : e($envoi['destinataire']) ?></td>
          <td><?= e(dateLisible($envoi['cree_le'])) ?></td>
          <td><?= $envoi['envoye_le'] ? 'Envoyé' : (strtotime($envoi['valable_jusqua']) < time() || $envoi['essais'] >= 5 ? 'Non envoyé' : 'En attente') ?></td>
        </tr>
      <?php endforeach ?>
      </tbody>
    </table>
  </div>
  <?php endif ?>
</section>
