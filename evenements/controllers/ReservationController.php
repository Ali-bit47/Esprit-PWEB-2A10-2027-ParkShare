<?php

declare(strict_types=1);

function reservationDepuisLigne(array $ligne): ReservationModel
{
    return new ReservationModel((int) $ligne['id'], $ligne['participant'], $ligne['statut'],
        $ligne['prenom'], $ligne['nom'], $ligne['telephone'], (int) $ligne['quantite']);
}

function nomCompletParticipant(ReservationModel $reservation): string
{
    return trim(($reservation->getPrenom() ?? '') . ' ' . ($reservation->getNom() ?? ''))
        ?: $reservation->getParticipant();
}

function placesRestantes(PDO $db, int $id, int $capacite): int
{
    $confirmees = requete($db,
        "SELECT COALESCE(SUM(quantite),0) FROM reservations WHERE evenement_id=? AND statut='confirmee'", [$id]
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
    $places = placesRestantes($db, $id, (int) $event['capacite']);
    if ($places === 0) return;
    $attente = requete($db, "SELECT id, quantite FROM reservations
        WHERE evenement_id=? AND statut='en_attente' ORDER BY attente_depuis,id", [$id])->fetchAll();
    foreach ($attente as $demande) {
        if ((int) $demande['quantite'] > $places) break;
        requete($db, "UPDATE reservations SET statut='confirmee', attente_depuis=NULL WHERE id=?", [$demande['id']]);
        $places -= (int) $demande['quantite'];
    }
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
    $prenom = trim((string) ($form['prenom'] ?? ''));
    $nom = trim((string) ($form['nom'] ?? ''));
    $telephone = preg_replace('/[\s.\-]+/', '', (string) ($form['telephone'] ?? ''));
    $quantite = filter_var($form['quantite'] ?? '', FILTER_VALIDATE_INT);
    if ($prenom === '' || $nom === '' || mb_strlen($prenom) > 80 || mb_strlen($nom) > 80
        || !preg_match('/^(?:\+216|00216)?[0-9]{8}$/D', $telephone)
        || !$quantite || $quantite < 1 || $quantite > (int) $event['capacite']) {
        throw new DomainException('Vérifiez le prénom, le nom, le téléphone tunisien et le nombre de places.');
    }
    if ($places < $quantite && !$attendre) {
        throw new DomainException('Il ne reste pas assez de places pour cette demande.');
    }
    $nouveauStatut = $places >= $quantite ? 'confirmee' : 'en_attente';
    $depuis = $nouveauStatut === 'confirmee' ? null : (new DateTimeImmutable())->format('Y-m-d H:i:s.u');
    if ($statut === 'annulee') {
        requete($db, 'UPDATE reservations SET statut=?, attente_depuis=?, prenom=?, nom=?, telephone=?, quantite=? WHERE evenement_id=? AND participant=?',
            [$nouveauStatut, $depuis, $prenom, $nom, $telephone, $quantite, $id, $participant]);
    } else {
        requete($db, 'INSERT INTO reservations (evenement_id, participant, statut, attente_depuis, prenom, nom, telephone, quantite) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$id, $participant, $nouveauStatut, $depuis, $prenom, $nom, $telephone, $quantite]);
    }
    return $nouveauStatut === 'confirmee' ? 'Réservation confirmée.' : 'Vous avez rejoint la liste d’attente.';
}

function annuler(PDO $db, int $id, string $participant): void
{
    $stmt = requete($db,
        "UPDATE reservations SET statut='annulee', attente_depuis=NULL
         WHERE evenement_id=? AND participant=? AND statut IN ('confirmee', 'en_attente')
         AND EXISTS (SELECT 1 FROM evenements WHERE id=? AND date_debut>?)",
        [$id, $participant, $id, date('Y-m-d H:i:s')]
    );
    if (!$stmt->rowCount()) {
        throw new DomainException('Cette réservation ne peut plus être annulée.');
    }
    promouvoirListeAttente($db, $id);
}

function retirerParticipant(PDO $db, int $evenementId, int $reservationId): void
{
    $stmt = requete(
        $db,
        "UPDATE reservations SET statut = 'annulee', attente_depuis=NULL
         WHERE id = ? AND evenement_id = ? AND statut IN ('confirmee', 'en_attente')",
        [$reservationId, $evenementId]
    );
    if (!$stmt->rowCount()) {
        throw new DomainException('Cette réservation ne peut plus être retirée.');
    }
    promouvoirListeAttente($db, $evenementId);
}

function participantsEvenement(PDO $db, int $id): array
{
    return requete(
        $db,
        'SELECT id, participant, statut, prenom, nom, telephone, quantite FROM reservations WHERE evenement_id = ? ORDER BY participant',
        [$id]
    )->fetchAll();
}


function reservationsParticipant(PDO $db, string $profil): array
{
    return requete($db, 'SELECT e.*, r.statut AS reservation, r.quantite
        FROM reservations r JOIN evenements e ON e.id=r.evenement_id
        WHERE r.participant=? ORDER BY e.date_debut', [$profil])->fetchAll();
}
