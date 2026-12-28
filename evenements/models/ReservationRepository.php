<?php

declare(strict_types=1);

function reservationDepuisLigne(array $ligne): ReservationModel
{
    return new ReservationModel((int) $ligne['id'], $ligne['participant'] === null ? null : (string) $ligne['participant'], $ligne['statut'],
        $ligne['prenom'], $ligne['nom'], $ligne['telephone'], (int) $ligne['quantite']);
}

function nomCompletParticipant(ReservationModel $reservation): string
{
    return trim(($reservation->getPrenom() ?? '') . ' ' . ($reservation->getNom() ?? ''))
        ?: nomCompte($reservation->getParticipant());
}

function placesRestantes(PDO $db, int $id, int $capacite): int
{
    $confirmees = requete($db,
        "SELECT COALESCE(SUM(quantite),0) FROM reservations WHERE evenement_id=? AND (statut='confirmee' OR (statut='en_attente' AND offre_jusqua > NOW()))", [$id]
    )->fetchColumn();
    return max(0, $capacite - (int) $confirmees);
}

function evenementReservable(array|false $event): bool
{
    return $event && $event['statut'] === 'publie' && strtotime($event['date_debut']) > time();
}

// Le contrôleur verrouille l’événement jusqu’à la fin de la transaction.
function promouvoirListeAttente(PDO $db, int $id): void
{
    $event = requete($db, 'SELECT capacite, statut, date_debut FROM evenements WHERE id=?', [$id])->fetch();
    if (!evenementReservable($event)) {
        return;
    }
    $expirees = requete($db, "SELECT id FROM reservations WHERE evenement_id=? AND statut='en_attente' AND offre_jusqua<=NOW()", [$id])->fetchAll(PDO::FETCH_COLUMN);
    foreach ($expirees as $reservationId) {
        libererPlaces($db, (int) $reservationId);
        requete($db, "UPDATE reservations SET statut='annulee', offre_jusqua=NULL WHERE id=?", [$reservationId]);
    }
    if (requete($db, "SELECT id FROM reservations WHERE evenement_id=? AND statut='en_attente' AND offre_jusqua>NOW()", [$id])->fetchColumn()) return;

    $demande = requete($db, "SELECT * FROM reservations WHERE evenement_id=? AND statut='en_attente'
        ORDER BY attente_depuis,id LIMIT 1", [$id])->fetch();
    if (!$demande || (int) $demande['quantite'] > placesRestantes($db, $id, (int) $event['capacite'])) return;
    $plan = placesDisponiblesSurPlan($db, $id);
    $choix = choisirPlacesAdjacentes($plan ?? [], (int) $demande['quantite'], (bool) $demande['places_separees']);
    if ($plan !== null && !$choix) return;
    attribuerGroupe($db, (int) $demande['id'], $choix, nomCompletParticipant(reservationDepuisLigne($demande)));
    requete($db, "UPDATE reservations SET offre_jusqua=LEAST(DATE_ADD(NOW(), INTERVAL 30 MINUTE), ?) WHERE id=?", [$event['date_debut'], $demande['id']]);
}

function reserver(PDO $db, int $id, string $participant, bool $attendre, array $form): string
{
    $event = requete($db, 'SELECT capacite, statut, date_debut FROM evenements WHERE id=?', [$id])->fetch();
    if (!evenementReservable($event)) {
        throw new DomainException('Cet événement est indisponible.');
    }
    $statut = requete($db, 'SELECT statut FROM reservations WHERE evenement_id=? AND participant=?', [$id, $participant])->fetchColumn();
    if (in_array($statut, ['confirmee', 'en_attente'], true)) {
        throw new DomainException($statut === 'confirmee' ? 'Vous avez déjà réservé cet événement.' : 'Vous êtes déjà sur la liste d’attente.');
    }
    $places = placesRestantes($db, $id, (int) $event['capacite']);
    [$prenom, $nom, $telephone] = coordonneesReservation($form);
    $plan = placesDisponiblesSurPlan($db, $id);
    // La confirmation part toujours à l’adresse du compte.
    $email = compteSite($participant)['email'] ?? null;
    $selection = $form['places_plan'] ?? [];
    $quantite = filter_var($form['quantite'] ?? '', FILTER_VALIDATE_INT);
    if ($plan !== null && ($form['quantite_depuis_plan'] ?? '') === '1' && is_array($selection)) {
        $quantite = $attendre ? max(1, count($selection)) : count($selection);
    }
    if (!$quantite || $quantite < 1 || $quantite > (int) $event['capacite']) {
        throw new DomainException('Vérifiez le nombre de places.');
    }
    $separees = ($form['places_separees'] ?? '') === '1';
    $choix = [];
    if ($plan !== null && !$attendre) {
        $choix = validerChoixPlaces($plan, $selection, $quantite);
    }
    if ($places < $quantite && !$attendre) {
        throw new DomainException('Il ne reste pas assez de places pour cette demande.');
    }
    $nouveauStatut = !$attendre && $places >= $quantite ? 'confirmee' : 'en_attente';
    $depuis = $nouveauStatut === 'confirmee' ? null : (new DateTimeImmutable())->format('Y-m-d H:i:s.u');
    if ($statut === 'annulee') {
        requete($db, 'UPDATE reservations SET statut=?, attente_depuis=?, prenom=?, nom=?, telephone=?, quantite=? WHERE evenement_id=? AND participant=?',
            [$nouveauStatut, $depuis, $prenom, $nom, $telephone, $quantite, $id, $participant]);
    } else {
        requete($db, 'INSERT INTO reservations (evenement_id, participant, statut, attente_depuis, prenom, nom, telephone, quantite) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$id, $participant, $nouveauStatut, $depuis, $prenom, $nom, $telephone, $quantite]);
    }
    $reservationId = (int) requete($db, 'SELECT id FROM reservations WHERE evenement_id=? AND participant=?', [$id,$participant])->fetchColumn();
    requete($db, 'UPDATE reservations SET offre_jusqua=NULL, places_separees=?, billet=?, arrive_le=NULL, archive_masquee=0 WHERE id=?',
        [(int) $separees, $nouveauStatut === 'confirmee' ? bin2hex(random_bytes(16)) : null, $reservationId]);
    oublierBilletsPlaces($db, $reservationId);
    requete($db,"UPDATE reservations SET email=?, confirmation_due=IF(statut='confirmee',NOW(),NULL),
        confirmation_envoyee=NULL,rappel_envoye=NULL WHERE id=?",[$email,$reservationId]);
    if ($nouveauStatut === 'confirmee') {
        attribuerGroupe($db, $reservationId, $choix, "$prenom $nom");
    } else {
        promouvoirListeAttente($db, $id);
    }
    return $nouveauStatut === 'confirmee' ? 'Réservation confirmée.' : 'Vous avez rejoint la liste d’attente.';
}

function annuler(PDO $db, int $id, string $participant): string
{
    $avant = requete($db, 'SELECT statut, quantite FROM reservations WHERE evenement_id=? AND participant=?', [$id, $participant])->fetch();
    $stmt = requete($db,
        "UPDATE reservations SET statut='annulee', attente_depuis=NULL, offre_jusqua=NULL
         WHERE evenement_id=? AND participant=? AND statut IN ('confirmee', 'en_attente')
         AND EXISTS (SELECT 1 FROM evenements WHERE id=? AND date_debut>?)",
        [$id, $participant, $id, date('Y-m-d H:i:s')]
    );
    if (!$stmt->rowCount()) {
        throw new DomainException('Cette réservation ne peut plus être annulée.');
    }
    $reservationId = (int) requete($db, 'SELECT id FROM reservations WHERE evenement_id=? AND participant=?', [$id,$participant])->fetchColumn();
    libererPlaces($db, $reservationId);
    promouvoirListeAttente($db, $id);
    if ($avant['statut'] === 'en_attente') return 'Vous avez quitté la liste d’attente.';
    return 'Réservation annulée. ' . ((int) $avant['quantite'] > 1 ? 'Vos places sont libérées.' : 'Votre place est libérée.');
}

// Retire une réservation annulée ou passée des archives du participant, ou la remet. L’administration garde l’historique.
function masquerArchive(PDO $db, int $id, string $participant, bool $masquer): void
{
    $reservation = reservationsParticipant($db, $participant, $id)[0] ?? null;
    if (!$reservation || reservationAVenir($reservation)) {
        throw new DomainException('Seule une réservation archivée peut être retirée.');
    }
    requete($db, 'UPDATE reservations SET archive_masquee=? WHERE id=? AND participant=?', [(int) $masquer, $reservation['reservation_id'], $participant]);
}

function reservationAVenir(array $reservation): bool
{
    return in_array($reservation['reservation'], ['confirmee', 'en_attente'], true) && strtotime($reservation['date_debut']) > time();
}

function retirerParticipant(PDO $db, int $evenementId, int $reservationId): void
{
    $stmt = requete(
        $db,
        "UPDATE reservations SET statut = 'annulee', attente_depuis=NULL, offre_jusqua=NULL
         WHERE id = ? AND evenement_id = ? AND statut IN ('confirmee', 'en_attente')",
        [$reservationId, $evenementId]
    );
    if (!$stmt->rowCount()) {
        throw new DomainException('Cette réservation ne peut plus être retirée.');
    }
    libererPlaces($db, $reservationId);
    promouvoirListeAttente($db, $evenementId);
}

function participantsEvenement(PDO $db, int $id): array
{
    return requete(
        $db,
        'SELECT id, participant, statut, prenom, nom, telephone, quantite, arrive_le FROM reservations WHERE evenement_id = ? ORDER BY nom, prenom, id',
        [$id]
    )->fetchAll();
}

// Les places de parking de chaque réservation, déjà mises en mots.
function placesParticipants(PDO $db, int $id): array
{
    $places = [];
    foreach (requete($db, 'SELECT p.reservation_id,p.niveau,p.numero FROM places_evenement p
        JOIN reservations r ON r.id=p.reservation_id WHERE r.evenement_id=? ORDER BY p.niveau,p.numero', [$id]) as $place) {
        $places[$place['reservation_id']][] = nomNiveau((int) $place['niveau']) . ' · ' . nomPlace((int) $place['numero']);
    }
    return $places;
}

function coordonneesReservation(array $form): array
{
    $noms = [];
    foreach (['prenom' => 'prénom', 'nom' => 'nom'] as $champ => $mot) {
        $valeur = preg_replace('/\s+/u', ' ', trim(is_string($form[$champ] ?? null) ? $form[$champ] : '')) ?? '';
        if ($valeur === '') throw new DomainException("Écrivez votre $mot.");
        if (mb_strlen($valeur) > 80 || !preg_match("/^[\p{L}\p{M}]+(?:[ '’.\-]+[\p{L}\p{M}]+)*\.?$/Du", $valeur)) {
            throw new DomainException("Votre $mot doit contenir seulement des lettres, un tiret ou une apostrophe (80 caractères maximum).");
        }
        $noms[] = $valeur;
    }
    [$prenom, $nom] = $noms;
    // Les 8 chiffres sont gardés sans l’indicatif.
    $telephone = preg_replace('/^(?:\+|00)216/', '', preg_replace('/[\s.\-]+/', '', is_string($form['telephone'] ?? null) ? $form['telephone'] : ''));
    if (!preg_match('/^[0-9]{8}$/D', $telephone)) throw new DomainException('Le numéro de téléphone doit contenir exactement 8 chiffres.');
    return [$prenom,$nom,$telephone];
}

function modifierCoordonneesReservation(PDO $db, int $id, string $participant, array $form): void
{
    $reservation = reservationsParticipant($db, $participant, $id)[0] ?? null;
    if (!$reservation || !evenementReservable($reservation) || $reservation['arrive_le']
        || !in_array($reservation['reservation'], ['confirmee', 'en_attente'], true)) {
        throw new DomainException('Les coordonnées de cette réservation ne peuvent plus être modifiées.');
    }
    [$prenom,$nom,$telephone] = coordonneesReservation($form);
    requete($db, 'UPDATE reservations SET prenom=?,nom=?,telephone=? WHERE id=? AND participant=?',
        [$prenom,$nom,$telephone,$reservation['reservation_id'],$participant]);
}

function reservationsParticipant(PDO $db, string $participant, ?int $evenementId = null): array
{
    $filtre = $evenementId === null ? '' : ' AND e.id=?';
    $params = $evenementId === null ? [$participant] : [$participant, $evenementId];
    return requete($db, 'SELECT e.*, r.statut AS reservation, r.quantite, r.id AS reservation_id, r.offre_jusqua, r.billet, r.arrive_le, r.archive_masquee, r.prenom, r.nom AS nom_participant, r.telephone, q.id AS quota_id, q.fin AS fin_parking, q.acces_consigne, q.acces_photo,
        p.id AS parking_id, p.nom AS parking_nom, p.ville AS parking_ville, p.niveaux AS parking_niveaux
        FROM reservations r JOIN evenements e ON e.id=r.evenement_id
        LEFT JOIN quotas_parking q ON q.evenement_id=e.id
        LEFT JOIN parkings_demo p ON p.id=COALESCE(q.parking_id,e.parking_propose_id)
        WHERE r.participant=?' . $filtre . ' ORDER BY e.date_debut', $params)->fetchAll();
}

function placesDisponiblesSurPlan(PDO $db, int $evenementId): ?array
{
    $quota = requete($db, 'SELECT id FROM quotas_parking WHERE evenement_id=?', [$evenementId])->fetchColumn();
    if (!$quota) return null;
    return requete($db, 'SELECT quota_id,niveau,numero,equipement FROM places_evenement
        WHERE quota_id=? AND invite IS NULL AND reservation_id IS NULL ORDER BY niveau,numero', [$quota])->fetchAll();
}

function validerChoixPlaces(array $plan, mixed $selection, int $quantite): array
{
    if (!is_array($selection) || count($selection) !== $quantite) {
        throw new DomainException('Choisissez exactement le nombre demandé sur le plan.');
    }
    $disponibles = [];
    foreach ($plan as $place) $disponibles[$place['niveau'] . ':' . $place['numero']] = $place;
    $choix = [];
    $indisponibles = [];
    $vus = [];
    foreach ($selection as $code) {
        if (!is_string($code) || !preg_match('/^([0-9]{1,3}):([1-9]|[1-5][0-9]|60)$/D', $code, $details) || isset($vus[$code])) {
            throw new DomainException('Vérifiez les places sélectionnées sur le plan.');
        }
        $vus[$code] = true;
        if (!isset($disponibles[$code])) {
            $indisponibles[] = nomNiveau((int) $details[1]) . ' · ' . nomPlace((int) $details[2]);
            continue;
        }
        $choix[] = $disponibles[$code];
    }
    if ($indisponibles) {
        throw new DomainException((count($indisponibles) === 1 ? 'Place désormais indisponible : ' : 'Places désormais indisponibles : ')
            . implode(', ', $indisponibles) . '. Choisissez les places manquantes sur le plan.');
    }
    return $choix;
}

function reservationModifiable(array $reservation): bool
{
    return $reservation['reservation'] === 'confirmee' && !$reservation['arrive_le']
        && !empty($reservation['quota_id']) && evenementReservable($reservation);
}

function planDeplacement(PDO $db, array $reservation): array
{
    return requete($db, 'SELECT quota_id,niveau,numero,equipement,(reservation_id <=> ?) AS actuelle
        FROM places_evenement WHERE quota_id=? AND (reservation_id=? OR (reservation_id IS NULL AND invite IS NULL))
        ORDER BY niveau,numero',
        [$reservation['reservation_id'], $reservation['quota_id'], $reservation['reservation_id']])->fetchAll();
}

function changerPlaces(PDO $db, int $id, string $participant, mixed $selection): void
{
    $reservation = reservationsParticipant($db, $participant, $id)[0] ?? null;
    if (!$reservation || !reservationModifiable($reservation)) {
        throw new DomainException('Cette réservation ne peut plus être modifiée.');
    }
    $reservationId = (int) $reservation['reservation_id'];
    $plan = planDeplacement($db, $reservation);
    $choix = validerChoixPlaces($plan, $selection, (int) $reservation['quantite']);
    attribuerGroupe($db, $reservationId, array_filter($choix, static fn ($place) => !$place['actuelle']),
        trim($reservation['prenom'] . ' ' . $reservation['nom_participant']) ?: nomCompte($participant));
    foreach ($plan as $place) {
        if (!$place['actuelle'] || in_array($place, $choix, true)) continue;
        requete($db, 'UPDATE places_evenement SET reservation_id=NULL, invite=NULL
            WHERE quota_id=? AND niveau=? AND numero=? AND reservation_id=?',
            [$place['quota_id'], $place['niveau'], $place['numero'], $reservationId]);
    }
    promouvoirListeAttente($db, $id);
}

function itineraireReservation(array $reservation): ?string
{
    if (!$reservation['parking_id']) return null;
    $ville = $reservation['parking_ville'] ?: $reservation['lieu'];
    $parking = nomAfficheParking((int) $reservation['parking_id'], ['nom'=>$reservation['parking_nom'], 'ville'=>$ville]);
    return 'https://www.google.com/maps/dir/?' . http_build_query([
        'api'=>1, 'destination'=>$parking . ', ' . $ville . ', Tunisie', 'travelmode'=>'driving',
    ]);
}

// Page « nouvel événement » de Google Agenda, déjà remplie. Le code du billet n’y figure jamais.
function googleAgenda(PDO $db, array $reservation): string
{
    $utc = new DateTimeZone('UTC');
    $debut = (new DateTimeImmutable($reservation['date_debut']))->setTimezone($utc);
    $fin = $reservation['date_fin'] ?: $reservation['fin_parking'];
    $dateFin = $fin ? (new DateTimeImmutable($fin))->setTimezone($utc) : $debut;
    // Google demande une fin : deux heures quand elle n’est pas connue.
    if ($dateFin <= $debut) $dateFin = $debut->modify('+2 hours');
    $notes = [];
    if ($reservation['parking_id']) {
        $notes[] = 'Parking : ' . nomAfficheParking((int) $reservation['parking_id'],
            ['nom' => $reservation['parking_nom'], 'ville' => $reservation['parking_ville'] ?: $reservation['lieu']]);
    }
    $places = [];
    foreach (requete($db, 'SELECT niveau, numero FROM places_evenement WHERE reservation_id=? ORDER BY niveau, numero', [$reservation['reservation_id']]) as $place) {
        $places[] = nomNiveau((int) $place['niveau']) . ' · ' . nomPlace((int) $place['numero']);
    }
    if ($places) $notes[] = (count($places) > 1 ? 'Places : ' : 'Place : ') . implode(', ', $places);
    return 'https://calendar.google.com/calendar/render?' . http_build_query([
        'action' => 'TEMPLATE', 'text' => $reservation['titre'],
        'dates' => $debut->format('Ymd\THis\Z') . '/' . $dateFin->format('Ymd\THis\Z'), 'ctz' => 'Africa/Tunis',
        'location' => $reservation['adresse_lieu'] ?: $reservation['lieu'], 'details' => implode("\n", $notes),
    ]);
}

// Fichier d’agenda joint aux e-mails.
function calendrierReservation(array $reservation): string
{
    $utc = new DateTimeZone('UTC');
    $debut = (new DateTimeImmutable($reservation['date_debut']))->setTimezone($utc);
    $fin = $reservation['date_fin'] ?: $reservation['fin_parking'];
    $dateFin = $fin ? (new DateTimeImmutable($fin))->setTimezone($utc) : null;
    $texte = static fn (string $valeur): string => strtr($valeur, [
        chr(92) => chr(92) . chr(92), chr(13) . chr(10) => chr(92) . 'n',
        chr(13) => chr(92) . 'n', chr(10) => chr(92) . 'n', ',' => chr(92) . ',', ';' => chr(92) . ';',
    ]);
    $lignes = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//ParkShare//Reservations//FR', 'BEGIN:VEVENT',
        'UID:reservation-' . (int) $reservation['reservation_id'] . '@parkshare.local',
        'DTSTAMP:' . gmdate('Ymd\THis\Z'), 'DTSTART:' . $debut->format('Ymd\THis\Z')];
    if ($dateFin && $dateFin > $debut) $lignes[] = 'DTEND:' . $dateFin->format('Ymd\THis\Z');
    $lignes[] = 'SUMMARY:' . $texte($reservation['titre']);
    $lignes[] = 'LOCATION:' . $texte($reservation['lieu']);
    array_push($lignes, 'BEGIN:VALARM', 'TRIGGER:-PT2H', 'ACTION:DISPLAY', 'DESCRIPTION:Rappel de réservation ParkShare', 'END:VALARM');
    $lignes[] = 'END:VEVENT';
    $lignes[] = 'END:VCALENDAR';
    $calendrier = '';
    foreach ($lignes as $ligne) {
        while (strlen($ligne) > 75) {
            $fragment = mb_strcut($ligne, 0, 75, 'UTF-8');
            $calendrier .= $fragment . chr(13) . chr(10);
            $ligne = ' ' . substr($ligne, strlen($fragment));
        }
        $calendrier .= $ligne . chr(13) . chr(10);
    }
    return $calendrier;
}

function choisirPlacesAdjacentes(array $plan, int $quantite, bool $separees): array
{
    $suite = [];
    $precedente = null;
    foreach ($plan as $place) {
        if ($precedente === null || $place['niveau'] !== $precedente['niveau']
            || (int) $place['numero'] !== (int) $precedente['numero'] + 1
            || intdiv((int) $place['numero'] - 1, 10) !== intdiv((int) $precedente['numero'] - 1, 10)) {
            $suite = [];
        }
        $suite[] = $place;
        if (count($suite) === $quantite) return $suite;
        $precedente = $place;
    }
    return $separees && count($plan) >= $quantite ? array_slice($plan, 0, $quantite) : [];
}

function attribuerGroupe(PDO $db, int $reservationId, array $places, string $nom): void
{
    foreach ($places as $place) {
        $modification = requete($db, 'UPDATE places_evenement SET reservation_id=?, invite=?
            WHERE quota_id=? AND niveau=? AND numero=? AND invite IS NULL AND reservation_id IS NULL',
            [$reservationId,mb_substr($nom, 0, 100),$place['quota_id'],$place['niveau'],$place['numero']]);
        if (!$modification->rowCount()) {
            throw new DomainException('Place désormais indisponible : ' . nomNiveau((int) $place['niveau'])
                . ' · ' . nomPlace((int) $place['numero']) . '. Choisissez une autre place sur le plan.');
        }
    }
}

function libererPlaces(PDO $db, int $reservationId): void
{
    requete($db, 'UPDATE places_evenement SET reservation_id=NULL, invite=NULL WHERE reservation_id=?', [$reservationId]);
}

function confirmerOffre(PDO $db, int $id, string $participant): void
{
    $modification = requete($db, "UPDATE reservations r JOIN evenements e ON e.id=r.evenement_id
        SET r.statut='confirmee', r.confirmation_due=NOW(), r.offre_jusqua=NULL, r.attente_depuis=NULL, r.billet=?
        WHERE r.evenement_id=? AND r.participant=? AND r.statut='en_attente'
          AND r.offre_jusqua>NOW() AND e.statut='publie' AND e.date_debut>NOW()",
        [bin2hex(random_bytes(16)),$id,$participant]);
    if (!$modification->rowCount()) throw new DomainException('Cette offre n’est plus disponible.');
    oublierBilletsPlaces($db, (int) requete($db, 'SELECT id FROM reservations WHERE evenement_id=? AND participant=?', [$id, $participant])->fetchColumn());
    promouvoirListeAttente($db, $id);
}

function identifierBilletControle(PDO $db, int $id, string $saisie): array
{
    if (preg_match('/^[0-9a-f]{32}$/D', $saisie)) {
        $evenements = requete($db, 'SELECT evenement_id FROM reservations WHERE billet=?
            UNION SELECT r.evenement_id FROM billets_places b JOIN reservations r ON r.id=b.reservation_id WHERE b.code=? LIMIT 2', [$saisie, $saisie])
            ->fetchAll(PDO::FETCH_COLUMN);
        return [count($evenements) === 1 ? (int) $evenements[0] : $id, $saisie];
    }
    if (strlen($saisie) > 2048) return [$id, ''];
    $url = parse_url($saisie);
    if (!in_array($url['scheme'] ?? '', ['https', 'http'], true)
        || basename($url['path'] ?? '') !== 'billet.php') return [$id, ''];
    parse_str($url['query'] ?? '', $parametres);
    $evenement = filter_var($parametres['evenement'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $code = $parametres['code'] ?? null;
    return $evenement && is_string($code) ? [$evenement, $code] : [$id, ''];
}

// Une réservation confirmée dont le billet n’a jamais été ouvert reçoit son code ici.
// Avec $billetId, c’est le code d’une seule de ses places.
function billetReservation(PDO $db, int $id, int $reservationId, int $billetId = 0): string
{
    if ($billetId) return (string) requete($db, 'SELECT code FROM billets_places WHERE id=? AND reservation_id=?', [$billetId, $reservationId])->fetchColumn();
    requete($db, "UPDATE reservations SET billet=? WHERE id=? AND evenement_id=? AND statut='confirmee' AND billet IS NULL",
        [bin2hex(random_bytes(16)), $reservationId, $id]);
    return (string) requete($db, 'SELECT billet FROM reservations WHERE id=? AND evenement_id=?', [$reservationId, $id])->fetchColumn();
}

function controleBillet(PDO $db, int $id, string $billet): array
{
    if (!preg_match('/^[0-9a-f]{32}$/D', $billet)) return ['etat' => 'invalide'];
    $chercher = static fn(string $filtre, string|int $valeur): array|false => requete($db, 'SELECT r.id AS reservation_id, r.statut AS reservation, r.arrive_le, r.quantite,
        r.participant, r.prenom, r.nom AS nom_participant, e.*, q.parking_id, p.nom AS nom, p.ville, p.niveaux
        FROM reservations r JOIN evenements e ON e.id=r.evenement_id
        LEFT JOIN quotas_parking q ON q.evenement_id=e.id
        LEFT JOIN parkings_demo p ON p.id=q.parking_id
        WHERE r.evenement_id=? AND ' . $filtre . '=?', [$id, $valeur])->fetch();
    $ligne = $chercher('r.billet', $billet);
    $billetPlace = $ligne ? false : requete($db, 'SELECT id, reservation_id FROM billets_places WHERE code=?', [$billet])->fetch();
    if ($billetPlace) $ligne = $chercher('r.id', (int) $billetPlace['reservation_id']);
    if (!$ligne) return ['etat' => 'invalide'];
    if ($ligne['reservation'] === 'annulee' || $ligne['statut'] === 'annule') return ['etat' => 'annule'];
    if ($ligne['reservation'] !== 'confirmee' || $ligne['statut'] !== 'publie') return ['etat' => 'invalide'];
    $places = requete($db, 'SELECT niveau, numero FROM places_evenement WHERE reservation_id=? ORDER BY niveau, numero',
        [$ligne['reservation_id']])->fetchAll();
    $ligne['places'] = array_map(static fn(array $place): string =>
        nomNiveau((int) $place['niveau']) . ' · ' . nomPlace((int) $place['numero']), $places);
    $ligne['nom_complet'] = trim($ligne['prenom'] . ' ' . $ligne['nom_participant']) ?: nomCompte($ligne['participant']);
    if ($billets = billetsPlaces($db, (int) $ligne['reservation_id'])) {
        $restants = array_filter($billets, static fn(array $b): bool => !$b['arrive_le']);
        $ligne['total'] = count($billets);
        $ligne['arrivees'] = $ligne['total'] - count($restants);
        if ($billetPlace) {
            $trouves = array_values(array_filter($billets, static fn(array $b): bool => $b['id'] === $billetPlace['id']));
            if (!$trouves) return ['etat' => 'invalide'];
            [$place] = $trouves;
            $ligne = ['billet_id' => (int) $place['id'], 'position' => $place['position'], 'quantite' => 1,
                'places' => array_filter([$place['place']]), 'arrive_le' => $place['arrive_le']] + $ligne;
        } else {
            // Le code de toute la réservation vaut pour les places qui ne sont pas encore arrivées.
            $ligne['places'] = array_values(array_filter(array_column($restants ?: $billets, 'place')));
            $ligne['quantite'] = count($restants) ?: $ligne['total'];
            $ligne['arrive_le'] = $restants ? null : max(array_column($billets, 'arrive_le'));
        }
    }
    $ligne['etat'] = $ligne['arrive_le'] ? 'utilise' : 'valide';
    return $ligne;
}

function pointerBillet(PDO $db, int $id, string $billet): void
{
    if (!preg_match('/^[0-9a-f]{32}$/D', $billet)) throw new DomainException('Code de billet invalide.');
    $controle = controleBillet($db, $id, $billet);
    if ($controle['etat'] === 'utilise') throw new DomainException('Billet déjà utilisé.');
    if ($controle['etat'] !== 'valide') throw new DomainException('Ce billet est invalide pour cet événement.');
    enregistrerArrivee($db, $controle, true);
}
