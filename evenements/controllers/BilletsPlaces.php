<?php

declare(strict_types=1);

// Une réservation de plusieurs places a un billet par place : chaque code n’enregistre que l’arrivée de sa place.
// Une réservation d’une seule place garde son code dans reservations.billet.

// Billets d’une réservation, dans l’ordre des places. Crée ceux qui manquent ; si une place change, le billet garde son code.
function billetsPlaces(PDO $db, int $reservationId): array
{
    $reservation = requete($db, 'SELECT quantite, statut, arrive_le FROM reservations WHERE id=?', [$reservationId])->fetch();
    $quantite = (int) ($reservation['quantite'] ?? 0);
    if ($quantite < 2) return [];
    $lire = static fn(): array => requete($db, 'SELECT id, rang, niveau, numero, code, arrive_le FROM billets_places WHERE reservation_id=? ORDER BY rang', [$reservationId])->fetchAll();
    $billets = $lire();
    if ($reservation['statut'] === 'confirmee') {
        $places = requete($db, 'SELECT niveau, numero FROM places_evenement WHERE reservation_id=? ORDER BY niveau, numero LIMIT ' . $quantite, [$reservationId])->fetchAll();
        // Sans plan de parking, les billets sont seulement numérotés.
        $places = array_pad($places, $quantite, ['niveau' => null, 'numero' => null]);
        $cle = static fn(array $l): string => $l['niveau'] === null ? '' : $l['niveau'] . ':' . $l['numero'];
        $attendues = array_map($cle, $places);
        $aPlacer = [];
        foreach ($billets as $billet) {
            $index = array_search($cle($billet), $attendues, true);
            if ($index === false) $aPlacer[] = $billet;
            else unset($attendues[$index]);
        }
        if ($attendues || $aPlacer) {
            $premiers = !$billets;
            $rang = $billets ? max(array_column($billets, 'rang')) : 0;
            foreach ($attendues as $index => $_) {
                $place = $places[$index];
                if ($billet = array_shift($aPlacer)) {
                    requete($db, 'UPDATE billets_places SET niveau=?, numero=? WHERE id=?', [$place['niveau'], $place['numero'], $billet['id']]);
                } else {
                    requete($db, 'INSERT IGNORE INTO billets_places (reservation_id, rang, niveau, numero, code, arrive_le) VALUES (?,?,?,?,?,?)',
                        [$reservationId, ++$rang, $place['niveau'], $place['numero'], bin2hex(random_bytes(16)), $premiers ? $reservation['arrive_le'] : null]);
                }
            }
            foreach ($aPlacer as $billet) requete($db, 'DELETE FROM billets_places WHERE id=?', [$billet['id']]);
            $billets = $lire();
        }
    }
    usort($billets, static fn(array $a, array $b): int => [$a['niveau'] ?? 99, $a['numero'] ?? 0, $a['rang']] <=> [$b['niveau'] ?? 99, $b['numero'] ?? 0, $b['rang']]);
    foreach ($billets as $index => &$billet) {
        $billet['position'] = $index + 1;
        $billet['total'] = count($billets);
        $billet['place'] = $billet['niveau'] === null ? '' : nomNiveau((int) $billet['niveau']) . ' · ' . nomPlace((int) $billet['numero']);
    }
    unset($billet);
    return $billets;
}

// Une nouvelle réservation repart avec de nouveaux codes : les anciens billets ne fonctionnent plus.
function oublierBilletsPlaces(PDO $db, int $reservationId): void
{
    requete($db, 'DELETE FROM billets_places WHERE reservation_id=?', [$reservationId]);
}

// Billets des réservations confirmées de plusieurs places d’un événement, par réservation.
function billetsEvenement(PDO $db, array $participants): array
{
    $billets = [];
    foreach ($participants as $ligne) {
        if ($ligne['statut'] === 'confirmee' && (int) $ligne['quantite'] > 1) $billets[(int) $ligne['id']] = billetsPlaces($db, (int) $ligne['id']);
    }
    return $billets;
}

// [places arrivées, places réservées]
function presenceReservation(array $ligne, array $billets): array
{
    if ($billets) return [count(array_filter(array_column($billets, 'arrive_le'))), count($billets)];
    return [$ligne['arrive_le'] ? (int) $ligne['quantite'] : 0, (int) $ligne['quantite']];
}

// $controle vient de controleBillet : un billet d’une seule place, ou le code de toute la réservation.
function enregistrerArrivee(PDO $db, array $controle, bool $arrive): void
{
    if (empty($controle['total'])) {
        requete($db, 'UPDATE reservations SET arrive_le=' . ($arrive ? 'NOW()' : 'NULL') . ' WHERE id=?', [$controle['reservation_id']]);
        return;
    }
    [$filtre, $valeur] = isset($controle['billet_id']) ? ['id', $controle['billet_id']] : ['reservation_id', $controle['reservation_id']];
    requete($db, 'UPDATE billets_places SET arrive_le=' . ($arrive ? 'COALESCE(arrive_le, NOW())' : 'NULL') . " WHERE $filtre=?", [$valeur]);
    // La réservation garde l’heure de la première arrivée.
    requete($db, 'UPDATE reservations SET arrive_le=(SELECT MIN(arrive_le) FROM billets_places WHERE reservation_id=?) WHERE id=?',
        [$controle['reservation_id'], $controle['reservation_id']]);
}
