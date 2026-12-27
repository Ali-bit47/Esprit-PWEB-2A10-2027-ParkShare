<?php
$arrivees = count(array_filter($participants, static fn(array $ligne): bool =>
    $ligne['statut'] === 'confirmee' && !empty($ligne['arrive_le'])));
$indicateurs = [
    ['Capacité', (int) $event['capacite'], 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M14 5a4 4 0 0 1 0 8m8 8v-2a4 4 0 0 0-3-4 M9 5a4 4 0 1 0 0 8 4 4 0 0 0 0-8'],
    ['Places confirmées', (int) $event['confirmees'], 'M5 3v4m14-4v4M3 9h18M9 15l2 2 4-4M3 5h18v16H3z'],
    ['Arrivées', $arrivees, 'M3 16v-4l3-6h12l3 6v4H3zm0 0v3m18-3v3M3 12h18M7 14h1m8 0h1'],
    ['Places restantes', max(0, (int) $event['capacite'] - (int) $event['confirmees']), 'M3 3h18v18H3zM9 17V7h4a3 3 0 0 1 0 6H9'],
];
?>
<div class="participants-titre">
  <a class="retour" href="index.php">← Tous les événements</a>
  <h1>Participants <span>Check-in</span></h1>
</div>
<section class="participants-evenement" aria-labelledby="participants-evenement-titre">
  <img src="<?= e(photoEvenement($event)) ?>" alt="">
  <div class="participants-evenement-infos">
    <h2 id="participants-evenement-titre"><?= e($event['titre']) ?></h2>
    <p><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 6-8 11-8 11s-8-5-8-11a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg><?= e(($event['adresse_lieu'] ?? '') ?: $event['lieu']) ?></p>
    <p><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18"/></svg><?= e(dateLisible($event['date_debut'])) ?></p>
  </div>
  <dl class="participants-indicateurs">
    <?php foreach ($indicateurs as $index => [$libelle, $nombre, $icone]): ?>
      <div>
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= e($icone) ?>"/></svg>
        <dt><?= e($libelle) ?></dt>
        <dd <?= $index === 2 ? 'id="participants-arrivees" aria-live="polite"' : '' ?>><?= $nombre ?></dd>
      </div>
    <?php endforeach ?>
  </dl>
</section>

<div class="participants-espace">
  <section class="participants-liste" aria-labelledby="participants-liste-titre">
    <div class="participants-liste-entete">
      <h2 id="participants-liste-titre">Liste des participants</h2>
      <form method="post" onsubmit="this.querySelector('button').disabled=true">
        <?php champsAction('rappel-test', $id, $jeton) ?>
        <button class="secondaire bouton-export" title="Uniquement au compte Gmail configuré, avec une place fictive.">
          <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="m3 6 9 7 9-7"/></svg>
          Envoyer un rappel test
        </button>
      </form>
      <a class="bouton secondaire bouton-export" href="?page=export-participants&amp;id=<?= $id ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m-4-4 4 4 4-4M5 16v4h14v-4"/></svg> Exporter CSV
      </a>
    </div>
    <label class="participants-recherche" id="participants-recherche" hidden>
      <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4 4"/></svg>
      <input type="search" placeholder="Rechercher un participant…" aria-label="Rechercher un participant par nom ou place">
    </label>
    <div class="tableau participants-table" role="region" aria-label="Participants et places" tabindex="0">
      <table>
        <thead><tr><th scope="col">Participant</th><th scope="col">Place de parking</th><th scope="col">Statut</th><th scope="col">Arrivée</th><th scope="col"><span class="participants-texte-cache">Actions</span></th></tr></thead>
        <tbody>
        <?php foreach ($participants as $ligne):
            $nom = nomCompletParticipant(reservationDepuisLigne($ligne));
            $reservationId = (int) $ligne['id'];
            $places = implode(', ', $placesParticipants[$reservationId] ?? []);
            $arrive = $ligne['statut'] === 'confirmee' && $ligne['arrive_le'];
        ?>
          <tr data-participant-reservation="<?= $reservationId ?>" data-participant-recherche="<?= e($nom . ' ' . $places . ' ' . ($ligne['telephone'] ?? '')) ?>">
            <th scope="row"><div class="participants-personne">
              <span class="participants-initiale" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($nom, 0, 1))) ?></span>
              <div><?= e($nom) ?><?php if ($ligne['telephone']): ?><small><?= e($ligne['telephone']) ?></small><?php endif ?></div>
            </div></th>
            <td><?= e($places ?: ((int) $ligne['quantite'] . ((int) $ligne['quantite'] === 1 ? ' place' : ' places'))) ?></td>
            <td><span data-participant-statut class="participants-badge <?= $arrive ? 'est-arrive' : e($ligne['statut']) ?>"><?= $arrive ? '✓ Arrivé' : e($statuts[$ligne['statut']]) ?></span></td>
            <td data-participant-heure><?= $arrive ? e(date('H \h i', strtotime($ligne['arrive_le']))) : '—' ?></td>
            <td>
              <?php if (in_array($ligne['statut'], ['confirmee', 'en_attente'], true)): ?>
                <form method="post">
                  <?php champsAction('retirer', $id, $jeton) ?>
                  <input type="hidden" name="reservation_id" value="<?= $reservationId ?>">
                  <button class="secondaire" aria-label="Retirer <?= e($nom) ?>">Retirer</button>
                </form>
              <?php endif ?>
            </td>
          </tr>
        <?php endforeach ?>
        <?php if (!$participants): ?><tr><td colspan="5">Aucune réservation.</td></tr><?php endif ?>
        <tr id="participants-aucun-resultat" hidden><td colspan="5">Aucun participant ne correspond à la recherche.</td></tr>
        </tbody>
      </table>
    </div>
  </section>

  <section class="participants-controle" aria-labelledby="participants-controle-titre">
    <h2 id="participants-controle-titre">Enregistrer une arrivée</h2>
    <div class="participants-camera">
      <svg viewBox="0 0 48 48" aria-hidden="true"><path d="M16 13l4-5h8l4 5h7a5 5 0 0 1 5 5v17a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5V18a5 5 0 0 1 5-5z"/><circle cx="24" cy="26" r="8"/></svg>
      <p>Scannez le QR du participant pour valider son arrivée.</p>
    </div>
    <button type="button" id="scanner-billet" hidden>Scanner le QR</button>
    <video id="camera-billet" playsinline muted hidden></video>
    <label class="bouton secondaire" id="ouvrir-image-billet" hidden>Ouvrir un PDF ou une image
      <input type="file" accept="application/pdf,.pdf,image/*" id="image-controle-billet" class="visuellement-cache">
    </label>
    <p id="etat-scan" role="status"></p>
    <form method="post" id="formulaire-controle-billet">
      <?php champsAction('pointer-billet', $id, $jeton) ?>
      <label for="code-billet">Saisir un code manuellement</label>
      <div>
        <input name="billet" id="code-billet" autocomplete="off" placeholder="Code du billet">
        <button>Vérifier</button>
      </div>
    </form>
  </section>
</div>

<dialog id="dialogue-controle-billet" aria-labelledby="titre-controle-billet">
  <form method="dialog" class="fermer-controle-billet"><button aria-label="Fermer">×</button></form>
  <div id="resultat-controle-billet"></div>
</dialog>

