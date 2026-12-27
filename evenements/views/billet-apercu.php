<article class="billet-apercu" aria-label="Récapitulatif de la réservation">
  <div class="billet-apercu-talon">
    <p class="billet-apercu-marque"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7h18v3a2 2 0 0 0 0 4v3H3v-3a2 2 0 0 0 0-4zM15 8v2m0 4v2"/></svg> <span class="pour-billet">Votre billet</span><span class="pour-attente">Votre demande</span></p>
    <p class="billet-apercu-titre"><?= e($event['titre']) ?></p>
    <p><?= e(dateLisible($event['date_debut'])) ?></p>
    <div class="billet-apercu-places">
      <span class="pour-billet">Parking</span>
      <span class="pour-attente">Liste d’attente</span>
      <strong data-apercu="places"></strong>
      <button type="button" data-modifier="places" aria-label="Modifier mes places" hidden>Modifier</button>
    </div>
  </div>
  <div class="billet-apercu-contact">
    <dl>
      <?php foreach (['nom' => ['Nom complet', 'prenom', 'mon nom'], 'telephone' => ['Téléphone', 'telephone', 'mon téléphone'], 'email' => ['E-mail', 'email', 'mon e-mail']] as $cle => [$libelle, $champ, $quoi]): ?>
        <div>
          <dt><?= $libelle ?></dt>
          <dd data-apercu="<?= $cle ?>"></dd>
          <button type="button" data-modifier="<?= $champ ?>" aria-label="Modifier <?= $quoi ?>" hidden>Modifier</button>
        </div>
      <?php endforeach ?>
    </dl>
    <p class="billet-apercu-note pour-billet"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h2v2h-2zM18 18h2v2h-2zM18 14h2M14 18v2"/></svg> Votre QR code sera prêt dès la confirmation.</p>
    <p class="billet-apercu-note pour-attente">Si une place se libère, vous aurez jusqu’à 30 minutes pour la confirmer dans Mes réservations.</p>
  </div>
</article>
