<?php

declare(strict_types=1);

// CRUD des réservations dans le back office : ajouter, modifier, supprimer.
// La lecture est dans participantsEvenement() et l’annulation dans retirerParticipant().

// Comptes actifs proposés dans le formulaire d’ajout.
function comptesReservables(): array
{
    require_once dirname(__DIR__, 2) . '/config/database.php';
    return Database::getConnexion()->query("SELECT id, prenom, nom, email, telephone FROM users WHERE statut='actif' ORDER BY nom, prenom")->fetchAll();
}

// Mêmes contrôles que pour le client, avec des messages adressés à l’administrateur.
function coordonneesParticipant(array $form): array
{
    try {
        return coordonneesReservation($form);
    } catch (DomainException $erreur) {
        throw new DomainException(strtr($erreur->getMessage(), ['Écrivez votre' => 'Écrivez le', 'Votre' => 'Le']));
    }
}

function quantiteReservation(array $form, int $capacite): int
{
    $quantite = filter_var($form['quantite'] ?? '', FILTER_VALIDATE_INT);
    if (!$quantite || $quantite < 1 || $quantite > $capacite) {
        throw new DomainException("Le nombre de places doit être compris entre 1 et $capacite.");
    }
    return $quantite;
}

// Créer : la réservation suit les règles de reserver(), avec des places choisies automatiquement sur le plan.
function ajouterReservation(PDO $db, int $id, array $form): void
{
    $email = trim(is_string($form['email'] ?? null) ? $form['email'] : '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new DomainException('Saisissez une adresse e-mail valide.');
    $trouves = array_filter(comptesReservables(), static fn (array $c): bool => mb_strtolower($c['email']) === mb_strtolower($email));
    if (!$trouves) throw new DomainException('Aucun compte actif n’utilise cette adresse e-mail.');
    $participant = (string) reset($trouves)['id'];

    $event = requete($db, 'SELECT capacite, statut, date_debut FROM evenements WHERE id=?', [$id])->fetch();
    if (!evenementReservable($event)) throw new DomainException('Cet événement n’accepte plus de réservations.');
    $statut = requete($db, 'SELECT statut FROM reservations WHERE evenement_id=? AND participant=?', [$id, $participant])->fetchColumn();
    if (in_array($statut, ['confirmee', 'en_attente'], true)) {
        throw new DomainException('Ce compte a déjà une réservation pour cet événement. Modifiez-la dans la liste.');
    }
    [$prenom, $nom, $telephone] = coordonneesParticipant($form);
    $quantite = quantiteReservation($form, (int) $event['capacite']);
    $choix = placesAutomatiques($db, $id, $quantite, (int) $event['capacite']);
    reserver($db, $id, $participant, false, [
        'prenom' => $prenom, 'nom' => $nom, 'telephone' => $telephone, 'quantite' => (string) $quantite, 'places_separees' => '1',
        'places_plan' => array_map(static fn (array $place): string => $place['niveau'] . ':' . $place['numero'], $choix),
    ]);
}

// Places libres attribuées par le site : voisines si possible. Tableau vide si l’événement n’a pas de plan.
function placesAutomatiques(PDO $db, int $id, int $nombre, int $capacite): array
{
    $restantes = placesRestantes($db, $id, $capacite);
    if ($restantes < $nombre) {
        throw new DomainException($restantes ? "Il reste seulement $restantes place" . ($restantes > 1 ? 's.' : '.') : 'Cet événement est complet.');
    }
    $plan = placesDisponiblesSurPlan($db, $id);
    if ($plan === null) return [];
    $choix = choisirPlacesAdjacentes($plan, $nombre, true);
    if (!$choix) throw new DomainException('Il ne reste pas assez de places libres sur le plan du parking.');
    return $choix;
}

// Modifier : nom, téléphone et nombre de places d’une réservation active.
function modifierReservation(PDO $db, int $id, int $reservationId, array $form): void
{
    $reservation = requete($db, 'SELECT r.statut, r.quantite, r.arrive_le, r.offre_jusqua, e.capacite, e.statut AS statut_evenement, e.date_debut
        FROM reservations r JOIN evenements e ON e.id=r.evenement_id WHERE r.id=? AND e.id=?', [$reservationId, $id])->fetch();
    if (!$reservation || !in_array($reservation['statut'], ['confirmee', 'en_attente'], true)
        || !evenementReservable(['statut' => $reservation['statut_evenement']] + $reservation)) {
        throw new DomainException('Cette réservation ne peut plus être modifiée.');
    }
    if ($reservation['arrive_le']) throw new DomainException('Ce participant est déjà arrivé. Annulez son arrivée avant de modifier sa réservation.');

    [$prenom, $nom, $telephone] = coordonneesParticipant($form);
    $quantite = quantiteReservation($form, (int) $reservation['capacite']);
    $ecart = $quantite - (int) $reservation['quantite'];
    if ($ecart && $reservation['offre_jusqua']) throw new DomainException('Une place est proposée à ce participant. Attendez sa réponse avant de changer le nombre de places.');

    $nouvelles = $ecart > 0 && $reservation['statut'] === 'confirmee' ? placesAutomatiques($db, $id, $ecart, (int) $reservation['capacite']) : [];
    requete($db, 'UPDATE reservations SET prenom=?, nom=?, telephone=?, quantite=? WHERE id=?', [$prenom, $nom, $telephone, $quantite, $reservationId]);
    attribuerGroupe($db, $reservationId, $nouvelles, "$prenom $nom");
    if ($ecart < 0) {
        // Les dernières places du groupe sont libérées.
        requete($db, 'UPDATE places_evenement SET reservation_id=NULL, invite=NULL WHERE reservation_id=? ORDER BY niveau DESC, numero DESC LIMIT ' . -$ecart, [$reservationId]);
    }
    requete($db, 'UPDATE places_evenement SET invite=? WHERE reservation_id=?', [mb_substr("$prenom $nom", 0, 100), $reservationId]);
    if ($reservation['statut'] === 'confirmee' && $ecart) {
        // Un billet par place : ceux des places rendues ne fonctionnent plus.
        if ($quantite === 1) oublierBilletsPlaces($db, $reservationId);
        else billetsPlaces($db, $reservationId);
    }
    if ($ecart < 0) promouvoirListeAttente($db, $id);
}

// Supprimer : effacement définitif, seulement après l’annulation. Les billets partent avec la réservation (ON DELETE CASCADE).
function supprimerReservation(PDO $db, int $id, int $reservationId): void
{
    $suppression = requete($db, "DELETE FROM reservations WHERE id=? AND evenement_id=? AND statut='annulee'", [$reservationId, $id]);
    if (!$suppression->rowCount()) throw new DomainException('Annulez la réservation avant de la supprimer.');
}
