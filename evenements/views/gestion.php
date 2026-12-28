<?php
// Gestion des événements : chiffres, recherche, onglets, liste ou calendrier.
$onglet = is_string($_GET['statut'] ?? null) && isset(ONGLETS_GESTION[$_GET['statut']]) ? $_GET['statut'] : '';
$tri = in_array($_GET['tri'] ?? '', ['titre', 'date', 'places'], true) ? $_GET['tri'] : '';
$sens = ($_GET['sens'] ?? '') === 'desc' ? 'desc' : '';
$filtresUrl = array_filter(['q' => $q, 'statut' => $onglet, 'selection' => $selectionIA, 'tri' => $tri, 'sens' => $sens], static fn(string $v): bool => $v !== '');
$prochain = $chiffres['prochain'];
$moisCourts = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
$joursCourts = ['Dim.', 'Lun.', 'Mar.', 'Mer.', 'Jeu.', 'Ven.', 'Sam.'];
$entete = static function (string $cle, string $libelle) use ($tri, $sens, $filtresUrl): void {
    $actif = $tri === $cle;
    $suivant = $actif && $sens === '' ? 'desc' : '';
    ?><th scope="col" <?= $actif ? 'aria-sort="' . ($sens ? 'descending' : 'ascending') . '"' : '' ?>><a href="?<?= e(http_build_query(['page' => 'gestion', 'tri' => $cle, 'sens' => $suivant] + $filtresUrl)) ?>" data-tri="<?= $cle ?>" data-sens="<?= $suivant ?>"><?= $libelle ?><svg viewBox="0 0 24 24" aria-hidden="true"><path class="tri-haut" d="m8 10 4-4 4 4"/><path class="tri-bas" d="m8 14 4 4 4-4"/></svg></a></th><?php
};
?>
<div class="ligne gestion-titre">
  <h1>Gestion des événements</h1>
  <a class="bouton" href="?page=form">+ Créer un événement</a>
</div>

<section class="gestion-chiffres" aria-label="Vue d’ensemble">
  <a class="gestion-chiffre<?= $chiffres['onglets']['a_valider'] ? ' a-traiter' : '' ?>" href="?page=gestion&amp;statut=a_valider" data-onglet="a_valider">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 11.500 11.500 14 16 9"/><path d="M5 4h14v16H5z"/></svg>
    <strong><?= $chiffres['onglets']['a_valider'] ?></strong><span>À valider</span>
  </a>
  <a class="gestion-chiffre" href="?page=gestion&amp;statut=publie" data-onglet="publie">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16v14H4zM4 10.500h16M8.500 3.500v5M15.500 3.500v5"/></svg>
    <strong><?= $chiffres['onglets']['publie'] ?></strong><span>Publiés<?php if ($chiffres['semaine']): ?><small><?= $chiffres['semaine'] ?> dans les 7 jours</small><?php endif ?></span>
  </a>
  <div class="gestion-chiffre">
    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="4"/><path d="M10 16.500v-9h2.600a2.700 2.700 0 0 1 0 5.400H10"/></svg>
    <strong><?= $chiffres['reservees'] ?></strong><span>Places réservées<small>sur <?= $chiffres['capacite'] ?></small></span>
    <progress max="<?= max(1, $chiffres['capacite']) ?>" value="<?= $chiffres['reservees'] ?>" aria-label="Places réservées"></progress>
  </div>
  <?php if ($prochain): ?>
    <a class="gestion-prochain" href="?page=participants&amp;id=<?= $prochain->getId() ?>">
      <img src="<?= e(photoEvenement($prochain)) ?>" alt="">
      <span><small><?= etatGestion($prochain) === 'en_cours' ? 'En cours' : e(dansCombien($prochain->getDateDebut()) . ' à ' . date('H:i', strtotime($prochain->getDateDebut()))) ?></small><strong><?= e($prochain->getTitre()) ?></strong><em>Ouvrir l’entrée →</em></span>
    </a>
  <?php endif ?>
</section>

<form method="get" class="recherche recherche-gestion" id="recherche-evenements">
  <input type="hidden" name="page" value="gestion">
  <input type="hidden" name="selection" value="<?= e($selectionIA) ?>">
  <input type="hidden" name="tri" value="<?= e($tri) ?>">
  <input type="hidden" name="sens" value="<?= e($sens) ?>">
  <div class="champ-gestion">
    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></svg>
    <input name="q" aria-label="Rechercher" placeholder="Rechercher par titre ou lieu" value="<?= e($q) ?>">
    <button type="button" class="ps-magic" data-open-helper aria-haspopup="dialog" aria-controls="ps-helper">✦ Recherche IA</button>
  </div>
  <div class="gestion-vues" role="group" aria-label="Affichage" hidden>
    <button type="button" data-vue="liste" aria-pressed="true"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 6h13M8 12h13M8 18h13M3.500 6h.01M3.500 12h.01M3.500 18h.01"/></svg> Liste</button>
    <button type="button" data-vue="calendrier" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16v14H4zM4 10.500h16M8.500 3.500v5M15.500 3.500v5"/></svg> Calendrier</button>
  </div>
  <a class="bouton secondaire bouton-export" id="exporter-evenements" target="_blank" href="?<?= e(http_build_query(['page' => 'export-evenements'] + $filtresUrl)) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m-4-4 4 4 4-4M5 16v4h14v-4"/></svg> Exporter</a>
  <div class="gestion-onglets" role="radiogroup" aria-label="Statut">
    <?php foreach (ONGLETS_GESTION as $cle => $libelle): ?>
      <label><input type="radio" name="statut" value="<?= $cle ?>" <?= $onglet === $cle ? 'checked' : '' ?>><span><?= $libelle ?> <b><?= $chiffres['onglets'][$cle] ?></b></span></label>
    <?php endforeach ?>
    <?php if ($selectionIA !== ''): ?><a class="ps-clear" id="effacer-selection" href="?page=gestion" aria-label="Effacer la recherche IA">✦ Recherche IA ×</a><?php endif ?>
  </div>
  <noscript><button class="secondaire">Rechercher</button></noscript>
</form>
<?php require __DIR__ . '/assistant.php' ?>

<section class="gestion-calendrier" id="gestion-calendrier" aria-label="Calendrier des événements" hidden></section>

<div id="resultats-evenements" aria-live="polite">
<?php if ($events): ?>
  <div class="tableau"><table>
    <thead><tr>
      <th class="gestion-case"><input type="checkbox" data-tout aria-label="Tout sélectionner" hidden></th>
      <?php $entete('titre', 'Événement'); $entete('date', 'Date') ?>
      <th scope="col">Statut</th>
      <?php $entete('places', 'Places') ?>
      <th scope="col">Actions</th>
    </tr></thead>
    <tbody>
    <?php foreach ($events as $item):
        $idEvent = (int) $item->getId();
        $etat = etatGestion($item);
        $debut = strtotime($item->getDateDebut());
        $enRetard = in_array($etat, ['brouillon', 'a_valider'], true) && $debut <= time();
        $reservees = $item->getPlacesConfirmees();
        $capacite = $item->getCapacite();
        $taux = min(100, (int) round($reservees * 100 / max(1, $capacite)));
        $attente = (int) ($chiffres['attente'][$idEvent] ?? 0);
        $titre = $item->getTitre();
    ?>
      <tr id="evenement-<?= $idEvent ?>" data-id="<?= $idEvent ?>" data-etat="<?= $etat ?>" data-jour="<?= date('Y-m-d', $debut) ?>" data-heure="<?= date('H:i', $debut) ?>" data-titre="<?= e($titre) ?>" data-reservees="<?= $reservees ?>">
        <td class="gestion-case"><input type="checkbox" data-choix value="<?= $idEvent ?>" aria-label="Sélectionner « <?= e($titre) ?> »" hidden></td>
        <td><div class="cellule-event"><img src="<?= e(photoEvenement($item)) ?>" alt="" loading="lazy"><div><strong><?= e($titre) ?></strong><span><?= e($item->getLieu()) ?></span><?php if ($item->getProposePar()): ?><small>Proposé par <?= e(nomCompte($item->getProposePar())) ?></small><?php endif ?></div></div></td>
        <td class="gestion-date"><strong><?= $joursCourts[(int) date('w', $debut)] ?> <?= date('j', $debut) ?> <?= $moisCourts[(int) date('n', $debut) - 1] ?><?= date('Y', $debut) !== date('Y') ? ' ' . date('Y', $debut) : '' ?></strong><span class="<?= $enRetard ? 'est-depassee' : '' ?>"><?= date('H:i', $debut) ?><?php if ($enRetard): ?> · Date passée<?php elseif ($debut > time() && $etat !== 'annule'): ?> · <?= e(dansCombien($item->getDateDebut())) ?><?php endif ?></span></td>
        <td class="gestion-statut"><span class="badge <?= $etat ?>"><?= e($statuts[$etat]) ?></span><?php if (isset($chiffres['sans_parking'][$idEvent])): ?><?php if (!$item->getProposePar()): ?><a href="parking.php?id=<?= $idEvent ?>">Choisir les places</a><?php else: ?><small>Parking non choisi</small><?php endif ?><?php endif ?></td>
        <td class="gestion-places"><span><strong><?= $reservees ?></strong> / <?= $capacite ?><?php if ($reservees >= $capacite && $capacite > 0): ?><b>Complet</b><?php endif ?></span>
          <span class="gestion-jauge<?= $taux >= 80 ? ' presque-plein' : '' ?>" aria-hidden="true"><i style="width:<?= $taux ?>%"></i></span>
          <?php if ($attente): ?><small><?= $attente ?> en attente</small><?php endif ?></td>
        <td><div class="actions">
          <?php if ($etat === 'a_valider'): ?>
            <form method="post">
              <?php champsAction('confirmer-evenement', $idEvent, $jeton) ?>
              <button class="gestion-confirmer">Confirmer</button>
            </form>
            <?php if ($item->getProposePar() !== null): ?>
              <details>
                <summary class="gestion-refuser">Refuser</summary>
                <form method="post">
                  <?php champsAction('refuser-evenement', $idEvent, $jeton) ?>
                  <label>Motif <textarea name="motif" rows="2" maxlength="500"></textarea></label>
                  <button class="secondaire">Envoyer le refus</button>
                </form>
              </details>
            <?php endif ?>
          <?php endif ?>
          <a class="action-icone" href="?page=participants&amp;id=<?= $idEvent ?>" title="Participants" aria-label="Participants"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0M16 3.500a4 4 0 0 1 0 7.500M22 21a7 7 0 0 0-4-6.300"/></svg></a>
          <a class="action-icone" href="?page=form&amp;id=<?= $idEvent ?>" title="Modifier" aria-label="Modifier"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20h9M16.500 3.500a2.100 2.100 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg></a>
          <form method="post"><?php champsAction('dupliquer', $idEvent, $jeton) ?><button class="action-icone" title="Dupliquer" aria-label="Dupliquer"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="8.500" y="8.500" width="12" height="12" rx="2"/><path d="M15.500 5.500v-1a1 1 0 0 0-1-1h-10a1 1 0 0 0-1 1v10a1 1 0 0 0 1 1h1"/></svg></button></form>
          <a class="action-icone action-supprimer" href="?page=suppression&amp;id=<?= $idEvent ?>" title="Supprimer" aria-label="Supprimer"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v6M14 11v6"/></svg></a>
        </div></td>
      </tr>
    <?php endforeach ?>
    </tbody>
  </table></div>
<?php else: ?>
  <div class="gestion-vide">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16v14H4zM4 10.500h16M8.500 3.500v5M15.500 3.500v5"/></svg>
    <p>Aucun événement à afficher.</p>
    <?php if ($filtresUrl): ?><a class="bouton secondaire" href="?page=gestion">Voir tous les événements</a><?php endif ?>
  </div>
<?php endif ?>
</div>

<form method="post" class="gestion-lot" id="gestion-lot" hidden>
  <input type="hidden" name="action" value="">
  <input type="hidden" name="jeton" value="<?= e($jeton) ?>">
  <input type="hidden" name="confirme" value="1">
  <p role="status"></p>
  <button type="button" data-lot="confirmer-lot">Confirmer</button>
  <button type="button" data-lot="exporter" class="secondaire">Exporter</button>
  <button type="button" data-lot="supprimer-lot" class="est-supprimer">Supprimer</button>
  <button type="button" data-lot="annuler" class="secondaire" aria-label="Annuler la sélection" title="Annuler la sélection"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button>
</form>

<dialog class="gestion-dialogue" id="gestion-supprimer" aria-labelledby="gestion-supprimer-titre">
  <span class="gestion-dialogue-icone"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v6M14 11v6"/></svg></span>
  <h2 id="gestion-supprimer-titre"></h2>
  <p></p>
  <form method="post">
    <?php champsAction('supprimer', 0, $jeton) ?>
    <input type="hidden" name="confirme" value="1">
    <button type="button" class="secondaire" data-fermer autofocus>Garder</button>
    <button class="est-supprimer">Supprimer définitivement</button>
  </form>
</dialog>
<dialog class="gestion-dialogue" id="gestion-refus" aria-labelledby="gestion-refus-titre">
  <h2 id="gestion-refus-titre"></h2>
  <form method="post">
    <?php champsAction('refuser-evenement', 0, $jeton) ?>
    <div class="gestion-motifs"><?php foreach (['Date ou horaire à préciser', 'Lieu introuvable', 'Description à compléter', 'Photo à remplacer', 'Événement déjà proposé'] as $motif): ?><button type="button" data-motif="<?= e($motif) ?>"><?= e($motif) ?></button><?php endforeach ?></div>
    <label>Motif envoyé à l’organisateur <textarea name="motif" rows="4" maxlength="500" aria-describedby="gestion-motif-erreur"></textarea><span class="champ-erreur" id="gestion-motif-erreur" role="alert"></span></label>
    <button type="button" class="secondaire" data-fermer>Fermer</button>
    <button>Envoyer le refus</button>
  </form>
</dialog>
