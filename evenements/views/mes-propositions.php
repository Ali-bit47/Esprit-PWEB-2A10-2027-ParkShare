<?php
// Suivi des événements proposés par le profil. Attend $events, $suivi, $revisions, $profil et $jeton.
// Une proposition annulée par son organisateur n’a plus de places : elle n’est plus affichée.
$groupes = ['attente' => [], 'brouillons' => [], 'publies' => [], 'archives' => []];
foreach ($events as $item) {
    if ($item->getProposePar() !== $profil || ($item->getStatut() === 'annule' && empty($suivi[$item->getId()]['places']))) continue;
    $passe = strtotime($item->getDateDebut()) <= time();
    $groupes[match (true) {
        $item->getStatut() === 'a_valider' => 'attente',
        $item->getStatut() === 'annule' || $passe => 'archives',
        $item->getStatut() === 'publie' => 'publies',
        default => 'brouillons',
    }][] = $item;
}
$titresGroupes = ['attente' => 'En attente de validation', 'brouillons' => 'À terminer', 'publies' => 'Publiés', 'archives' => 'Passés et annulés'];
?>
<div class="propositions-tete">
  <h1>Mes propositions</h1>
  <?php if (array_filter($groupes)): ?><a class="bouton" href="?page=proposer">+ Nouvelle proposition</a><?php endif ?>
</div>
<?php if (!array_filter($groupes)): ?>
  <div class="reservation-vide">
    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18"/></svg>
    <p><strong>Vous n’avez pas encore proposé d’événement</strong>Vos brouillons et vos événements envoyés à l’administrateur apparaîtront ici.</p>
    <a class="bouton" href="?page=proposer">Proposer un événement</a>
  </div>
<?php endif ?>
<?php foreach (array_filter($groupes) as $groupe => $liste): ?>
<h2 class="propositions-groupe"><?= $titresGroupes[$groupe] ?> <span><?= count($liste) ?></span></h2>
<?php foreach ($liste as $item):
    $itemId = (int) $item->getId();
    $etat = $item->getStatut();
    $refus = $etat === 'brouillon' ? ($revisions[$itemId] ?? null) : null;
    $parking = $suivi[$itemId] ?? null;
    $nbPlaces = (int) ($parking['places'] ?? 0);
    $debutItem = strtotime($item->getDateDebut());
    $finItem = $item->dateFin ? strtotime($item->dateFin) : 0;
    $passe = $debutItem <= time();
    $nomEtat = match (true) {
        $refus !== null => 'Refusée',
        $etat === 'a_valider' => 'En attente',
        $etat === 'annule' => 'Annulé',
        $passe => 'Passé',
        $etat === 'publie' => 'Publié',
        default => 'Brouillon',
    };
    $classeEtat = $refus !== null ? 'annulee' : ($etat === 'a_valider' ? 'en_attente' : ($passe && $etat !== 'annule' ? '' : $etat));
?>
<?php if ($groupe === 'archives'): ?>
  <article class="proposition-archive" id="proposition-<?= $itemId ?>" data-statut="<?= e($etat) ?>">
    <img src="<?= e(photoEvenement($item)) ?>" alt="" loading="lazy">
    <div><h3><?= e($item->getTitre()) ?></h3><p><?= e($item->getLieu()) ?> · <?= e(dateLongue($item->getDateDebut())) ?></p></div>
    <span class="badge <?= e($classeEtat) ?>"><?= $nomEtat ?></span>
    <?php if ($etat === 'brouillon'): ?>
      <a class="bouton secondaire" href="?page=revision&amp;id=<?= $itemId ?>">Changer la date</a>
    <?php elseif ($nbPlaces): ?>
      <a class="bouton secondaire" href="parking.php?id=<?= $itemId ?>">Voir le parking</a>
    <?php endif ?>
  </article>
<?php else: ?>
  <article class="proposition-carte" id="proposition-<?= $itemId ?>" data-statut="<?= e($etat) ?>">
    <div class="proposition-visuel">
      <img src="<?= e(photoEvenement($item)) ?>" alt="">
      <span><?= $passe ? 'Date passée' : e(dansCombien($item->getDateDebut())) ?></span>
    </div>
    <div class="proposition-corps">
      <div class="proposition-nom"><h3><?= e($item->getTitre()) ?></h3><span class="badge <?= e($classeEtat) ?>"><?= $nomEtat ?></span></div>
      <dl class="proposition-faits">
        <div><dt>Date</dt><dd><?= e(dateLongue($item->getDateDebut())) ?><small><?= date('H:i', $debutItem) ?><?= $finItem > $debutItem ? ' → ' . ($finItem - $debutItem < 86400 ? '' : e(date('d/m', $finItem)) . ', ') . date('H:i', $finItem) : '' ?></small></dd></div>
        <div><dt>Lieu</dt><dd><?= e($item->getLieu()) ?><?php if ($parking): ?><small><?= e($parking['nom']) ?></small><?php endif ?></dd></div>
        <div><dt>Parking</dt><dd><?php if ($nbPlaces): ?><?= $nbPlaces ?> place<?= $nbPlaces > 1 ? 's' : '' ?><small><?= $etat === 'publie' ? $item->getPlacesConfirmees() . ' réservée' . ($item->getPlacesConfirmees() > 1 ? 's' : '') : ($parking['total'] === null ? 'Prix non renseigné' : e(montantDT((int) $parking['total'])) . ' au total') ?></small><?php else: ?>Places à choisir<?php endif ?></dd></div>
      </dl>
      <?php if ($refus !== null): ?><p class="proposition-refus"><strong>Motif du refus</strong> <?= e($refus) ?></p><?php endif ?>
      <?php $etapes = ['Informations' => true, 'Places' => $nbPlaces > 0, 'Envoi' => $etat !== 'brouillon', 'Publication' => $etat === 'publie']; $suivante = array_search(false, $etapes, true); ?>
      <ol class="proposition-suivi" aria-label="Avancement">
        <?php foreach ($etapes as $nomEtape => $faite): ?><li class="<?= $faite ? 'faite' : ($nomEtape === $suivante ? 'suivante' : '') ?>" <?= $nomEtape === $suivante ? 'aria-current="step"' : '' ?>><?= $nomEtape ?><?php if ($faite): ?><span class="panorama-a11y"> : terminé</span><?php endif ?></li><?php endforeach ?>
      </ol>
      <div class="proposition-actions">
        <?php if ($etat === 'brouillon'): ?>
          <a class="bouton" href="parking.php?id=<?= $itemId ?>"><?= $nbPlaces ? 'Vérifier et envoyer' : 'Choisir les places' ?></a>
          <a class="bouton secondaire" href="?page=revision&amp;id=<?= $itemId ?>">Modifier</a>
        <?php elseif ($etat === 'a_valider'): ?>
          <a class="bouton secondaire" href="?page=revision&amp;id=<?= $itemId ?>">Modifier</a>
          <a class="bouton secondaire" href="parking.php?id=<?= $itemId ?>">Voir le parking</a>
          <button type="button" class="bouton-liberer" data-liberer="retirer-<?= $itemId ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg> Annuler</button>
        <?php else: ?>
          <a class="bouton" href="parking.php?id=<?= $itemId ?>">Parking et invités</a>
          <a class="bouton secondaire" href="?page=detail&amp;id=<?= $itemId ?>">Voir la fiche</a>
        <?php endif ?>
      </div>
    </div>
    <?php if ($etat === 'a_valider'): ?>
    <dialog class="dialogue-liberer" id="retirer-<?= $itemId ?>" aria-labelledby="titre-retirer-<?= $itemId ?>">
      <span class="dialogue-icone"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></span>
      <h2 id="titre-retirer-<?= $itemId ?>">Annuler cette proposition ?</h2>
      <p>« <?= e($item->getTitre()) ?> » ne sera plus examiné par l’administrateur<?= $nbPlaces ? ' et ses <strong>' . $nbPlaces . ' place' . ($nbPlaces > 1 ? 's' : '') . '</strong> de parking seront libérées' : '' ?>. La proposition disparaîtra de votre liste.</p>
      <div class="actions">
        <form method="dialog"><button class="secondaire" autofocus>Garder ma proposition</button></form>
        <form method="post" data-confirmer-liberer><?php champsAction('retirer-proposition', $itemId, $jeton) ?><button>Annuler la proposition</button></form>
      </div>
    </dialog>
    <?php endif ?>
  </article>
<?php endif ?>
<?php endforeach ?>
<?php endforeach ?>
