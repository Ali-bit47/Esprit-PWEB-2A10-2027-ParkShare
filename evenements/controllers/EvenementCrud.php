<?php

declare(strict_types=1);

function evenementDepuisLigne(array $ligne): EvenementModel
{
    return new EvenementModel(
        (int) $ligne['id'], $ligne['titre'], $ligne['lieu'], $ligne['date_debut'],
        (int) $ligne['capacite'], $ligne['statut'], $ligne['propose_par'],
        $ligne['image_url'], (int) $ligne['confirmees']
    );
}

function placesRestantesEvenement(EvenementModel $evenement): int
{
    return max(0, $evenement->getCapacite() - $evenement->getPlacesConfirmees());
}

function evenements(PDO $db, ?int $id = null): array
{
    $filtre = $id === null ? '' : ' WHERE e.id = ? ';
    return requete($db,
        "SELECT e.*, COALESCE(SUM(r.quantite), 0) AS confirmees
         FROM evenements e LEFT JOIN reservations r
             ON r.evenement_id = e.id AND r.statut = 'confirmee'
         " . $filtre . " GROUP BY e.id, e.titre, e.lieu, e.date_debut, e.capacite, e.statut, e.image_url, e.propose_par, e.date_fin, e.parking_propose_id ORDER BY e.date_debut, e.id", $id === null ? [] : [$id]
    )->fetchAll();
}

function imageEvenement(array $form, array $fichier, string $ancienne): string
{
    if (($fichier['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $formats = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
        $temp = $fichier['tmp_name'] ?? '';
        $infos = is_uploaded_file($temp) ? @getimagesize($temp) : false;
        if ($fichier['error'] !== UPLOAD_ERR_OK || ($fichier['size'] ?? 0) > 5000000
            || !$infos || !isset($formats[$infos[2]])) {
            throw new DomainException('Choisissez une image JPG, PNG ou WebP de 5 Mo maximum.');
        }
        $nom = bin2hex(random_bytes(16)) . '.' . $formats[$infos[2]];
        if (!move_uploaded_file($temp, dirname(__DIR__) . '/public/uploads/' . $nom)) {
            throw new DomainException('Impossible d’enregistrer cette image.');
        }
        return 'uploads/' . $nom;
    }

    $url = trim((string) ($form['image_url'] ?? ''));
    if ($url === '') {
        return $ancienne;
    }
    if (strlen($url) > 2048 || !filter_var($url, FILTER_VALIDATE_URL)
        || !in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['https', 'http'], true)) {
        throw new DomainException('Collez un lien direct vers une image commençant par https:// ou http://.');
    }
    return $url;
}

function enregistrer(PDO $db, int $id, array $form, array $fichier = [], ?string $proposePar = null): void
{
    $titre = trim((string) ($form['titre'] ?? ''));
    $lieu = trim((string) ($form['lieu'] ?? ''));
    $date = (string) ($form['date'] ?? '') . 'T' . (string) ($form['heure'] ?? '');
    $debut = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $date);
    $existant = $id ? requete($db, 'SELECT * FROM evenements WHERE id=?', [$id])->fetch() : null;
    if ($id && !$existant) {
        throw new DomainException('Cet événement n’existe plus.');
    }
    $quota = $id ? requete($db, 'SELECT id FROM quotas_parking WHERE evenement_id=?', [$id])->fetchColumn() : false;
    $capacite = (int) ($existant['capacite'] ?? 1);
    $statut = $proposePar !== null ? 'a_valider' : (string) ($form['statut'] ?? '');
    if (!$id && $statut === 'publie') {
        $statut = 'a_valider';
    }
    if ($titre === '' || $lieu === '' || strlen($titre) > 150 || strlen($lieu) > 150
        || !$debut || $debut->format('Y-m-d\TH:i') !== $date
        || !in_array($statut, ['brouillon', 'publie', 'annule', 'a_valider'], true)) {
        throw new DomainException('Vérifiez le titre, le lieu, la date et l’heure de début.');
    }
    if (in_array($statut, ['publie', 'a_valider'], true) && $debut <= new DateTimeImmutable()) {
        throw new DomainException('Choisissez une date future pour publier cet événement.');
    }

    $parkingSaisi = (int) ($form['parking_propose'] ?? 0);
    if ($id && $statut === 'publie' && !$quota && ($existant['propose_par'] !== null
        || $existant['parking_propose_id'] !== null || $parkingSaisi)) {
        throw new DomainException('L’organisateur doit d’abord renseigner le parking.');
    }
    $parkingPropose = $existant['parking_propose_id'] ?? null;
    $dateFinSql = $existant['date_fin'] ?? null;
    if ($quota) {
        // Le départ et le parking d’un quota existant servent au contrôle des chevauchements.
        $lieu = $existant['lieu'];
        $debut = new DateTimeImmutable($existant['date_debut']);
    } elseif (!$id || $parkingSaisi || ($form['date_fin'] ?? '') !== '' || ($form['heure_fin'] ?? '') !== '') {
        $parkingPropose = (int) ($form['parking_propose'] ?? 0);
        $lieu = enregistrerParkingPropose($db, $parkingPropose, (int) ($form['localite_id'] ?? 0), $lieu);
        $fin = (string) ($form['date_fin'] ?? '') . 'T' . (string) ($form['heure_fin'] ?? '');
        $dateFin = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $fin);
        if (!$dateFin || $dateFin->format('Y-m-d\TH:i') !== $fin || $dateFin <= $debut) {
            throw new DomainException('La date et l’heure de fin doivent suivre le début.');
        }
        $dateFinSql = $dateFin->format('Y-m-d H:i:s');
    }
    $ancienne = $existant['image_url'] ?? '';
    $image = imageEvenement($form, $fichier, (string) $ancienne);
    $valeurs = [$titre, $lieu, $debut->format('Y-m-d H:i:s'), $capacite, $statut, $image];
    if (!$id) {
        requete($db, 'INSERT INTO evenements (titre, lieu, date_debut, capacite, statut, image_url, propose_par, date_fin, parking_propose_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', [...$valeurs, $proposePar, $dateFinSql, $parkingPropose]);
        return;
    }
    $confirmees = requete($db, "SELECT COALESCE(SUM(quantite),0) FROM reservations WHERE evenement_id = ? AND statut = 'confirmee'", [$id])->fetchColumn();
    if ($statut === 'publie' && $capacite < (int) $confirmees) {
        throw new DomainException('La capacité est inférieure aux réservations confirmées.');
    }
    requete($db, 'UPDATE evenements SET titre=?, lieu=?, date_debut=?, capacite=?, statut=?, image_url=?, date_fin=?, parking_propose_id=? WHERE id=?', [...$valeurs, $dateFinSql, $parkingPropose, $id]);
    if ($statut !== 'publie') {
        requete($db, "UPDATE reservations SET statut='annulee' WHERE evenement_id=? AND statut IN ('confirmee', 'en_attente')", [$id]);
    } else {
        promouvoirListeAttente($db, $id);
    }
}

function supprimer(PDO $db, int $id, bool $confirme): void
{
    if (!$confirme) {
        throw new DomainException('Confirmez la suppression de cet événement.');
    }
    requete($db, 'DELETE FROM reservations WHERE evenement_id = ?', [$id]);
    $stmt = requete($db, 'DELETE FROM evenements WHERE id = ?', [$id]);
    if (!$stmt->rowCount()) {
        throw new DomainException('Cet événement n’existe plus.');
    }
}

function confirmerEvenement(PDO $db, int $id): void
{
    $stmt = requete($db, "UPDATE evenements SET statut='publie'
        WHERE id=? AND statut='a_valider' AND date_debut > ?
          AND ((propose_par IS NULL AND parking_propose_id IS NULL) OR EXISTS (SELECT 1 FROM quotas_parking q WHERE q.evenement_id=evenements.id))", [$id, date('Y-m-d H:i:s')]);
    if (!$stmt->rowCount()) {
        throw new DomainException('Vérifiez que l’événement est à venir et que l’organisateur a renseigné le parking.');
    }
}
