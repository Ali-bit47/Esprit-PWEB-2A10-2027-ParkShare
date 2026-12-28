<?php
// Les personnes attendues d’abord, puis les arrivées, la liste d’attente et les annulations.
$billetsLigne = static fn(array $l): array => $billetsParticipants[(int) $l['id']] ?? [];
$presence = static fn(array $l): array => presenceReservation($l, $billetsLigne($l));
$etatLigne = static fn(array $l): string => match (true) {
    $l['statut'] === 'confirmee' && $presence($l)[0] >= $presence($l)[1] => 'arrive',
    $l['statut'] === 'confirmee' => 'attendu',
    $l['statut'] === 'en_attente' => 'attente',
    default => 'annule',
};
$rangs = ['attendu' => 0, 'arrive' => 1, 'attente' => 2, 'annule' => 3];
usort($participants, static fn(array $a, array $b): int => $rangs[$etatLigne($a)] <=> $rangs[$etatLigne($b)]);

$nombres = array_fill_keys(array_keys($rangs), 0);
$placesArrivees = 0;
$dernieres = [];
foreach ($participants as $ligne) {
    $nombres[$etatLigne($ligne)]++;
    if ($ligne['statut'] !== 'confirmee' || !$ligne['arrive_le']) continue;
    $placesArrivees += $presence($ligne)[0];
    // Les places d’un même groupe arrivées ensemble tiennent sur une ligne.
    foreach ($billetsLigne($ligne) ?: [['arrive_le' => $ligne['arrive_le'], 'place' => implode(', ', $placesParticipants[(int) $ligne['id']] ?? [])]] as $arrivee) {
        if (!$arrivee['arrive_le']) continue;
        $cle = $ligne['id'] . '|' . $arrivee['arrive_le'];
        $dernieres[$cle] ??= ['ligne' => $ligne, 'heure' => $arrivee['arrive_le'], 'places' => []];
        $dernieres[$cle]['places'][] = $arrivee['place'];
    }
}
usort($dernieres, static fn(array $a, array $b): int => $b['heure'] <=> $a['heure']);
$dernieres = array_slice($dernieres, 0, 3);

$confirmees = (int) $event['confirmees'];
$capacite = (int) $event['capacite'];
$part = $confirmees ? min(100, (int) round($placesArrivees * 100 / $confirmees)) : 0;
$debut = strtotime($event['date_debut']);
$fin = !empty($event['date_fin']) ? strtotime($event['date_fin']) : $debut + 4 * 3600;
$jours = (int) (new DateTime('today'))->diff(new DateTime(date('Y-m-d', $debut)))->format('%r%a');
$moment = match (true) {
    $event['statut'] === 'annule' => 'Annulé',
    time() > $fin => 'Terminé',
    time() >= $debut => 'En cours',
    $jours <= 0 => 'Aujourd’hui',
    $jours === 1 => 'Demain',
    default => "Dans $jours jours",
};
$ouvert = $event['statut'] === 'publie';
$modifiable = evenementReservable($event);
$heure = static fn(string $date): string => (date('Y-m-d', strtotime($date)) === date('Y-m-d') ? '' : date('d/m · ', strtotime($date))) . date('H \h i', strtotime($date));
$nomLigne = static fn(array $l): string => nomCompletParticipant(reservationDepuisLigne($l));
$filtres = ['tous' => ['Tous', count($participants)], 'attendu' => ['Attendus', $nombres['attendu']], 'arrive' => ['Arrivés', $nombres['arrive']],
    'attente' => ['En attente', $nombres['attente']], 'annule' => ['Annulés', $nombres['annule']]];
?>
<div class="participants-titre">
  <a class="retour" href="index.php?page=gestion">← Tous les événements</a>
  <h1>Participants</h1>
</div>
<section class="participants-evenement" aria-labelledby="participants-evenement-titre">
  <img src="<?= e(photoEvenement($event)) ?>" alt="">
  <div class="participants-evenement-infos">
    <span class="participants-moment"><?= e($moment) ?></span>
    <h2 id="participants-evenement-titre"><?= e($event['titre']) ?></h2>
    <p><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 6-8 11-8 11s-8-5-8-11a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg><?= e(($event['adresse_lieu'] ?? '') ?: $event['lieu']) ?></p>
    <p><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18"/></svg><?= e(dateLisible($event['date_debut'])) ?></p>
  </div>
  <div class="participants-indicateurs">
    <div class="participants-jauge" data-direct="jauge">
      <svg viewBox="0 0 120 120" aria-hidden="true"><circle cx="60" cy="60" r="51"/><circle class="participants-jauge-part<?= $part ? '' : ' est-vide' ?>" cx="60" cy="60" r="51" pathLength="100" stroke-dasharray="<?= $part ?> 100"/></svg>
      <p><strong id="participants-arrivees"><?= $placesArrivees ?></strong><span>sur <?= $confirmees ?></span></p>
      <small><?= $placesArrivees > 1 ? 'places arrivées' : 'place arrivée' ?></small>
    </div>
    <dl data-direct="nombres">
      <div><dt>Capacité</dt><dd><?= $capacite ?></dd></div>
      <div><dt>Places confirmées</dt><dd><?= $confirmees ?></dd></div>
      <div><dt>Places restantes</dt><dd><?= max(0, $capacite - $confirmees) ?></dd></div>
    </dl>
  </div>
</section>

<div class="participants-espace">
  <section class="participants-controle" aria-labelledby="participants-controle-titre">
    <header class="scan-entete">
      <h2 id="participants-controle-titre">Enregistrer une arrivée</h2>
      <span class="scan-compte" data-direct="scan-compte"><?= $placesArrivees ?> / <?= $confirmees ?></span>
      <button type="button" id="scan-son" class="scan-outil" aria-pressed="true" aria-label="Couper le son" hidden>
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9v6h4l5 4V5L8 9z"/><path class="scan-ondes" d="M16.500 8.500a5 5 0 0 1 0 7M19 6a8.500 8.500 0 0 1 0 12"/><path class="scan-muet" d="m17 9.500 5 5m0-5-5 5"/></svg>
      </button>
      <button type="button" id="scan-plein-ecran" class="scan-outil" aria-pressed="false" aria-label="Plein écran" hidden>
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9V4h5m6 0h5v5m0 6v5h-5m-6 0H4v-5"/></svg>
      </button>
    </header>
    <div class="scan-cadre" id="scan-cadre">
      <video id="camera-billet" playsinline muted hidden></video>
      <svg class="scan-trace" id="scan-trace" aria-hidden="true"><polygon points=""/></svg>
      <span class="scan-viseur" aria-hidden="true"><i></i><i></i><i></i><i></i><b></b></span>
      <div class="scan-accueil" id="scan-accueil">
        <svg viewBox="0 0 48 48" aria-hidden="true"><path d="M6 6h14v14H6zM28 6h14v14H28zM6 28h14v14H6zM11 11h4v4h-4zM33 11h4v4h-4zM11 33h4v4h-4zM28 28h5v5h-5zM37 28h5v5M28 38v4h5M37 37h5v5h-5z"/></svg>
        <button type="button" id="scanner-billet" hidden>Scanner le QR</button>
        <label class="bouton secondaire" id="ouvrir-image-billet" hidden>Ouvrir un PDF ou une image
          <input type="file" accept="application/pdf,.pdf,image/*" id="image-controle-billet" class="visuellement-cache">
        </label>
      </div>
      <div class="scan-commandes" id="scan-commandes" hidden>
        <button type="button" id="scan-lampe" class="scan-outil" aria-pressed="false" aria-label="Allumer la lampe" hidden><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M13 3 5 14h6l-1 7 8-11h-6z"/></svg></button>
        <button type="button" id="scan-arreter">Arrêter la caméra</button>
        <button type="button" id="scan-retourner" class="scan-outil" aria-label="Changer de caméra" hidden><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 11a8 8 0 0 0-14-4.500L4 9m0-5v5h5M4 13a8 8 0 0 0 14 4.500l2-2.500m0 5v-5h-5"/></svg></button>
      </div>
      <div id="resultat-controle-billet" hidden></div>
    </div>
    <p id="etat-scan" role="status"></p>
    <label class="scan-auto" id="scan-auto" hidden><input type="checkbox" role="switch"><span aria-hidden="true"></span>Valider automatiquement</label>
    <form method="post" id="formulaire-controle-billet">
      <?php champsAction('pointer-billet', $id, $jeton) ?>
      <label for="code-billet">Saisir un code manuellement</label>
      <div>
        <input name="billet" id="code-billet" autocomplete="off" autocapitalize="none" spellcheck="false" placeholder="Code du billet">
        <button>Vérifier</button>
      </div>
    </form>
    <div class="scan-dernieres" data-direct="dernieres">
      <?php if ($dernieres): ?>
        <h3>Dernières arrivées</h3>
        <ul>
          <?php foreach ($dernieres as $arrivee): ?>
            <li><span><?= e($nomLigne($arrivee['ligne'])) ?></span><small><?= e(implode(', ', array_filter($arrivee['places']))) ?></small><time><?= e($heure($arrivee['heure'])) ?></time></li>
          <?php endforeach ?>
        </ul>
      <?php endif ?>
    </div>
  </section>

  <section class="participants-liste" aria-labelledby="participants-liste-titre">
    <div class="participants-liste-entete">
      <h2 id="participants-liste-titre">Liste des participants</h2>
      <?php if ($modifiable): ?><button type="button" class="bouton-export" id="ajouter-reservation" hidden><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg> Ajouter</button><?php endif ?>
      <form method="post" onsubmit="this.querySelector('button').disabled=true">
        <?php champsAction('rappel-test', $id, $jeton) ?>
        <button class="secondaire bouton-export" title="Uniquement au compte Gmail configuré, avec une place fictive.">
          <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="m3 6 9 7 9-7"/></svg>
          Envoyer un rappel test
        </button>
      </form>
      <a class="bouton secondaire bouton-export" target="_blank" href="?page=export-participants&amp;id=<?= $id ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m-4-4 4 4 4-4M5 16v4h14v-4"/></svg> Exporter
      </a>
    </div>
    <div class="participants-outils" id="participants-outils" hidden>
      <label class="participants-recherche" id="participants-recherche">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4 4"/></svg>
        <input type="search" placeholder="Rechercher un participant…" aria-label="Rechercher un participant par nom, téléphone ou place">
      </label>
      <div class="participants-filtres" role="group" aria-label="Filtrer les participants">
        <?php foreach ($filtres as $cle => [$libelle, $nombre]): ?>
          <button type="button" data-filtre="<?= $cle ?>" aria-pressed="<?= $cle === 'tous' ? 'true' : 'false' ?>"><?= e($libelle) ?> <span data-direct="compte-<?= $cle ?>"><?= $nombre ?></span></button>
        <?php endforeach ?>
      </div>
    </div>
    <div class="participants-table">
      <table>
        <thead><tr><th scope="col">Participant</th><th scope="col">Place de parking</th><th scope="col">Arrivée</th><th scope="col"><span class="participants-texte-cache">Actions</span></th></tr></thead>
        <tbody data-direct="lignes">
        <?php foreach ($participants as $ligne):
            $nom = $nomLigne($ligne);
            $etat = $etatLigne($ligne);
            $reservationId = (int) $ligne['id'];
            $places = $placesParticipants[$reservationId] ?? [];
            $quantite = (int) $ligne['quantite'];
            $billets = $ligne['statut'] === 'confirmee' ? $billetsLigne($ligne) : [];
            [$arrivees] = $presence($ligne);
        ?>
          <tr class="ligne-<?= $etat ?>" data-participant-reservation="<?= $reservationId ?>" data-etat="<?= $etat ?>" data-participant-recherche="<?= e($nom . ' ' . implode(' ', $places) . ' ' . ($ligne['telephone'] ?? '')) ?>">
            <th scope="row"><div class="participants-personne">
              <span class="participants-initiale" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($nom, 0, 1))) ?></span>
              <div><?= e($nom) ?><?php if ($ligne['telephone']): ?><small><?= e($ligne['telephone']) ?></small><?php endif ?></div>
            </div></th>
            <td><?php if ($billets && $ouvert): ?><ul class="participants-places"><?php foreach ($billets as $billet):
                $nomPlace = $billet['place'] ?: 'Place ' . $billet['position'];
                $geste = $billet['arrive_le'] ? 'Annuler l’arrivée' : 'Marquer arrivé'; ?><li><button type="button" class="participants-place<?= $billet['arrive_le'] ? ' est-arrivee' : '' ?>" data-arrivee="<?= $billet['arrive_le'] ? 'annuler-arrivee' : 'valider-billet' ?>" data-place="<?= (int) $billet['id'] ?>" title="<?= $geste ?>" aria-label="<?= e($nomPlace . ', ' . $nom . ' : ' . mb_strtolower($geste)) ?>"><?php if ($billet['arrive_le']): ?><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12.500 4.500 4.500L19 7.500"/></svg><?php endif ?><?= e($nomPlace) ?></button></li><?php endforeach ?></ul><?php elseif ($places): ?><ul class="participants-places"><?php foreach ($places as $place): ?><li><?= e($place) ?></li><?php endforeach ?></ul><?php else: ?><?= $quantite ?> <?= $quantite === 1 ? 'place' : 'places' ?><?php endif ?></td>
            <td>
              <?php if ($etat === 'arrive'): ?>
                <span class="participants-heure"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12.500 4.500 4.500L19 7.500"/></svg><?= e($heure($ligne['arrive_le'] ?? max(array_column($billetsLigne($ligne), 'arrive_le') ?: ['now']) ?? 'now')) ?></span>
              <?php elseif ($etat === 'attendu' && $ouvert): ?>
                <?php if ($arrivees): ?><span class="participants-partiel"><?= $arrivees ?> / <?= count($billets) ?></span><?php endif ?>
                <button type="button" class="participants-arrivee" data-arrivee="valider-billet" aria-label="Marquer <?= e($nom) ?> comme arrivé" hidden>Marquer arrivé</button>
              <?php else: ?>
                <span class="participants-badge <?= e($ligne['statut']) ?>"><?= e($statuts[$ligne['statut']]) ?></span>
              <?php endif ?>
            </td>
            <td><div class="participants-actions">
              <?php if ($modifiable && !$arrivees && in_array($etat, ['attendu', 'attente'], true)): ?>
                <button type="button" class="participants-icone" data-modifier="<?= e(json_encode(['reservation_id' => $reservationId, 'prenom' => (string) $ligne['prenom'], 'nom' => (string) $ligne['nom'], 'telephone' => (string) $ligne['telephone'], 'quantite' => $quantite], JSON_THROW_ON_ERROR)) ?>" aria-label="Modifier la réservation de <?= e($nom) ?>" data-infobulle="Modifier"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20h4L19 9l-4-4L4 16zM13 7l4 4"/></svg></button>
              <?php endif ?>
              <?php if ($etat === 'annule'): ?>
                <form method="post" data-supprimer="<?= e($nom) ?>">
                  <?php champsAction('supprimer-reservation', $id, $jeton) ?>
                  <input type="hidden" name="reservation_id" value="<?= $reservationId ?>">
                  <button class="participants-icone est-retrait" aria-label="Supprimer définitivement la réservation de <?= e($nom) ?>" data-infobulle="Supprimer"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v5m4-5v5"/></svg></button>
                </form>
              <?php endif ?>
              <?php if ($etat === 'arrive' && $ouvert): ?>
                <button type="button" class="participants-icone" data-arrivee="annuler-arrivee" aria-label="Annuler l’arrivée de <?= e($nom) ?>" data-infobulle="Annuler l’arrivée" hidden><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 14 4 9l5-5M4 9h10a6 6 0 0 1 0 12h-3"/></svg></button>
              <?php elseif (in_array($etat, ['attendu', 'attente'], true) && !($etat === 'attendu' && $arrivees)): ?>
                <form method="post" data-retirer="<?= e($nom) ?>">
                  <?php champsAction('retirer', $id, $jeton) ?>
                  <input type="hidden" name="reservation_id" value="<?= $reservationId ?>">
                  <button class="participants-icone est-retrait" aria-label="Retirer <?= e($nom) ?>" data-infobulle="Retirer"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button>
                </form>
              <?php endif ?>
            </div></td>
          </tr>
        <?php endforeach ?>
        <?php if (!$participants): ?><tr class="participants-vide"><td colspan="4">Aucune réservation.</td></tr><?php endif ?>
        <tr class="participants-vide" id="participants-aucun-resultat" hidden><td colspan="4">Aucun participant trouvé.</td></tr>
        </tbody>
      </table>
    </div>
    <p class="participants-erreur" id="participants-erreur" role="status"></p>
  </section>
</div>

<dialog id="dialogue-retirer" class="participants-dialogue" aria-labelledby="dialogue-retirer-titre">
  <h2 id="dialogue-retirer-titre">Retirer <span></span> ?</h2>
  <p>Sa réservation sera annulée et ses places seront libérées.</p>
  <form method="dialog"><button class="secondaire" value="non">Garder</button><button class="est-retrait" value="oui">Retirer</button></form>
</dialog>

<dialog id="dialogue-supprimer" class="participants-dialogue" aria-labelledby="dialogue-supprimer-titre">
  <h2 id="dialogue-supprimer-titre">Supprimer la réservation de <span></span> ?</h2>
  <p>Elle disparaîtra aussi de l’historique. Cette action est définitive.</p>
  <form method="dialog"><button class="secondaire" value="non">Garder</button><button class="est-retrait" value="oui">Supprimer</button></form>
</dialog>

<?php if ($modifiable): ?>
<dialog id="dialogue-reservation" class="participants-dialogue" aria-labelledby="dialogue-reservation-titre"<?= $saisieReservation ? ' data-saisie="' . e(json_encode($saisieReservation, JSON_THROW_ON_ERROR)) . '"' : '' ?>>
  <h2 id="dialogue-reservation-titre">Ajouter une réservation</h2>
  <form method="post" novalidate data-capacite="<?= $capacite ?>">
    <?php champsAction('ajouter-reservation', $id, $jeton) ?>
    <input type="hidden" name="reservation_id">
    <div class="champ-reservation">
      <label for="reservation-email">E-mail du compte</label>
      <input id="reservation-email" name="email" inputmode="email" list="comptes-reservables" autocomplete="off" aria-describedby="reservation-email-erreur">
      <p class="champ-erreur" id="reservation-email-erreur" aria-live="polite"></p>
    </div>
    <datalist id="comptes-reservables"><?php foreach (comptesReservables() as $c): ?><option value="<?= e($c['email']) ?>" data-prenom="<?= e($c['prenom']) ?>" data-nom="<?= e($c['nom']) ?>" data-telephone="<?= e($c['telephone']) ?>"><?= e($c['prenom'] . ' ' . $c['nom']) ?></option><?php endforeach ?></datalist>
    <div class="champ-reservation">
      <label for="reservation-prenom">Prénom</label>
      <input id="reservation-prenom" name="prenom" autocomplete="off" aria-describedby="reservation-prenom-erreur">
      <p class="champ-erreur" id="reservation-prenom-erreur" aria-live="polite"></p>
    </div>
    <div class="champ-reservation">
      <label for="reservation-nom">Nom</label>
      <input id="reservation-nom" name="nom" autocomplete="off" aria-describedby="reservation-nom-erreur">
      <p class="champ-erreur" id="reservation-nom-erreur" aria-live="polite"></p>
    </div>
    <div class="champ-reservation">
      <label for="reservation-telephone">Téléphone</label>
      <input id="reservation-telephone" name="telephone" type="tel" inputmode="tel" autocomplete="off" aria-describedby="reservation-telephone-erreur">
      <p class="champ-erreur" id="reservation-telephone-erreur" aria-live="polite"></p>
    </div>
    <div class="champ-reservation">
      <label for="reservation-quantite">Nombre de places</label>
      <input id="reservation-quantite" name="quantite" inputmode="numeric" autocomplete="off" aria-describedby="reservation-quantite-erreur">
      <p class="champ-erreur" id="reservation-quantite-erreur" aria-live="polite"></p>
    </div>
    <button type="button" class="secondaire" data-fermer>Fermer</button><button data-envoyer>Ajouter</button>
  </form>
</dialog>
<?php endif ?>
