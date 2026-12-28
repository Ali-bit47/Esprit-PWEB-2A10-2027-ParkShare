<?php

declare(strict_types=1);

function categoriesEvenements(): array
{
    return ['mariage' => 'Mariage', 'musique' => 'Concert', 'sport' => 'Sport', 'autre' => 'Autre'];
}

function categorieEvenement(EvenementModel $evenement): string
{
    if (isset(categoriesEvenements()[$evenement->getCategorie()])) return $evenement->getCategorie();
    $titre = lieuNormalise($evenement->getTitre());
    return match (true) {
        preg_match('/\b(mariage|noces|wedding|fiancailles)\b/u', $titre) === 1 => 'mariage',
        preg_match('/\b(concert|musique|chanson|dj)\b/u', $titre) === 1 => 'musique',
        preg_match('/\b(match|sport|football|course|marathon|tournoi)\b/u', $titre) === 1 => 'sport',
        default => 'autre',
    };
}

function evenementDepuisLigne(array $ligne): EvenementModel
{
    return new EvenementModel(
        (int) $ligne['id'], $ligne['titre'], $ligne['lieu'], $ligne['date_debut'],
        (int) $ligne['capacite'], $ligne['statut'], $ligne['propose_par'] === null ? null : (string) $ligne['propose_par'],
        $ligne['image_url'], (int) $ligne['confirmees'], $ligne['categorie'] ?? '',
        isset($ligne['latitude_lieu'], $ligne['longitude_lieu']) ? [(float) $ligne['latitude_lieu'], (float) $ligne['longitude_lieu']] : null,
        json_decode($ligne['options_publiques'] ?? '{}', true)['credit_photo'] ?? null,
        $ligne['description'] ?? '', $ligne['date_fin'] ?? null, $ligne['adresse_lieu'] ?? '',
        $ligne['organisateur_public'] ?? '', $ligne['infos_pratiques'] ?? ''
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
         " . $filtre . " GROUP BY e.id, e.titre, e.lieu, e.date_debut, e.capacite, e.statut, e.image_url, e.propose_par, e.date_fin, e.parking_propose_id, e.motif_refus, e.categorie, e.adresse_lieu, e.latitude_lieu, e.longitude_lieu, e.description, e.organisateur_public, e.infos_pratiques, e.options_publiques ORDER BY e.date_debut, e.id", $id === null ? [] : [$id]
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
        $image=$form['image_suggestion']??'';
        if (!$ancienne && is_string($image) && in_array($image, catalogueVisuelsEvenement(), true)) return $image;
        if (!$ancienne && in_array($image,['atelier','mobilite','accueil-sidi-bou-said'],true)) return 'images/'.$image.'.png';
        return $ancienne;
    }
    if (strlen($url) > 2048 || !filter_var($url, FILTER_VALIDATE_URL)
        || !in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['https', 'http'], true)) {
        throw new DomainException('Collez un lien direct vers une image commençant par https:// ou http://.');
    }
    return $url;
}

function optionsPubliquesEvenement(array $form, array $existant): array
{
    $options = json_decode($existant['options_publiques'] ?? '{}', true) ?: [];
    foreach (['programme'=>900, 'acces_evenement'=>20, 'lien_inscription'=>500, 'public_evenement'=>20,
        'acces_pmr'=>5, 'description_ar'=>700] as $champ => $maximum) {
        if (!array_key_exists($champ, $form)) continue;
        $valeur = $form[$champ];
        if (!is_string($valeur) || mb_strlen(trim($valeur)) > $maximum) {
            throw new DomainException('Vérifiez la longueur des options de l’événement.');
        }
        $options[$champ] = trim($valeur);
    }
    foreach (['acces_evenement'=>['', 'gratuit', 'payant', 'invitation'], 'public_evenement'=>['', 'tout-public', 'familles', 'enfants', 'adultes'], 'acces_pmr'=>['','1']] as $champ=>$choix) {
        if (!in_array($options[$champ] ?? '', $choix, true)) throw new DomainException('Choisissez une option d’accès valide.');
    }
    $lien = $options['lien_inscription'] ?? '';
    if ($lien !== '' && (!filter_var($lien, FILTER_VALIDATE_URL) || !preg_match('~^https?://~i', $lien))) {
        throw new DomainException('Le lien d’inscription doit commencer par https:// ou http://.');
    }
    $programme = preg_split('/\R/u', $options['programme'] ?? '', -1, PREG_SPLIT_NO_EMPTY) ?: [];
    if (count($programme) > 8) throw new DomainException('Le programme accepte jusqu’à huit étapes.');
    foreach ($programme as $ligne) {
        if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d\s+\S/u', trim($ligne))) {
            throw new DomainException('Utilisez le format 18:30 Accueil pour chaque étape du programme.');
        }
    }
    foreach (['programme','description_ar'] as $champ) {
        if (isset($options[$champ])) $options[$champ] = masquerInsultes($options[$champ]);
    }
    return array_filter($options, static fn ($valeur) => $valeur !== '');
}

function enregistrer(PDO $db, int $id, array $form, array $fichier = [], ?string $proposePar = null): void
{
    $titre = masquerInsultes(trim((string) ($form['titre'] ?? '')));
    $adresse = masquerInsultes(trim((string) ($form['lieu'] ?? '')));
    $lieu = masquerInsultes(trim((string) ($form['lieu_catalogue'] ?? ''))) ?: $adresse;
    $latitude = filter_var($form['latitude_lieu'] ?? '', FILTER_VALIDATE_FLOAT);
    $longitude = filter_var($form['longitude_lieu'] ?? '', FILTER_VALIDATE_FLOAT);
    $pointValide = $latitude !== false && $longitude !== false
        && $latitude >= 30.12 && $latitude <= 37.65 && $longitude >= 7.35 && $longitude <= 11.68;
    $adresse = $pointValide && $adresse !== $lieu ? $adresse : '';
    if (mb_strlen($adresse) > 200) throw new DomainException('Choisissez une adresse de 200 caractères maximum.');
    $date = (string) ($form['date'] ?? '') . 'T' . (string) ($form['heure'] ?? '');
    $debut = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $date);
    $existant = $id ? requete($db, 'SELECT * FROM evenements WHERE id=?', [$id])->fetch() : null;
    if ($id && !$existant) {
        throw new DomainException('Cet événement n’existe plus.');
    }
    if ($id && $proposePar !== null && (!memeCompte($existant['propose_par'], $proposePar) || !in_array($existant['statut'], ['brouillon', 'a_valider'], true))) {
        throw new DomainException('Cette proposition ne peut plus être modifiée.');
    }
    $categorie = (string) ($form['categorie'] ?? $existant['categorie'] ?? '');
    if ($categorie !== '' && !isset(categoriesEvenements()[$categorie])) {
        throw new DomainException('Choisissez une catégorie valide.');
    }
    $quota = $id ? requete($db, 'SELECT * FROM quotas_parking WHERE evenement_id=?', [$id])->fetch() : false;
    $capacite = (int) ($existant['capacite'] ?? 1);
    $statut = $proposePar !== null ? ($existant['statut'] ?? 'brouillon') : (string) ($form['statut'] ?? '');
    if (!$id && $statut === 'publie') {
        $statut = 'a_valider';
    }
    if ($titre === '' || $lieu === '' || strlen($titre) > 150 || strlen($lieu) > 150
        || !$debut || $debut->format('Y-m-d\TH:i') !== $date
        || !in_array($statut, ['brouillon', 'publie', 'annule', 'a_valider'], true)) {
        throw new DomainException('Vérifiez le titre, le lieu, la date et l’heure de début.');
    }
    $publicationPasseeConservee = $proposePar === null && $statut === 'publie'
        && ($existant['statut'] ?? null) === 'publie'
        && $debut->format('Y-m-d H:i:s') === $existant['date_debut'];
    if (!$publicationPasseeConservee && ($proposePar !== null || in_array($statut, ['publie', 'a_valider'], true))
        && $debut <= new DateTimeImmutable()) {
        throw new DomainException('Choisissez une date future pour publier cet événement.');
    }

    if ($proposePar === null && $existant && $existant['propose_par'] !== null
        && ($existant['statut'] === 'brouillon' || ($existant['statut'] === 'annule' && !$quota)) && in_array($statut, ['a_valider', 'publie'], true)) {
        throw new DomainException('L’organisateur doit envoyer la proposition pour validation.');
    }
    $parkingSaisi = (int) ($form['parking_propose'] ?? 0);
    // Le plan affiché dans le formulaire envoie « plan_parking ». Sans lui, les places actuelles restent telles quelles.
    $planSaisi = $id && isset($form['plan_parking']);
    $codesPlan = $planSaisi ? ($form['places'] ?? []) : [];
    if (!is_array($codesPlan) || ($planSaisi && (int) $form['plan_parking'] !== $parkingSaisi)) {
        throw new DomainException('Le plan ne correspond plus au parking choisi. Vérifiez les places avant de réessayer.');
    }
    $premieresPlaces = !$quota && $codesPlan && $statut !== 'annule' && ($proposePar !== null || $existant['propose_par'] === null);
    if ($id && $statut === 'publie' && !$quota && !$premieresPlaces && ($existant['propose_par'] !== null
        || $existant['parking_propose_id'] !== null || $parkingSaisi)) {
        throw new DomainException($existant['propose_par'] !== null ? 'L’organisateur doit d’abord renseigner le parking.' : 'Choisissez les places de parking avant de publier cet événement.');
    }
    $parkingPropose = $existant['parking_propose_id'] ?? null;
    $dateFinSql = $existant['date_fin'] ?? null;
    if ($quota || !$id || $parkingSaisi || ($form['date_fin'] ?? '') !== '' || ($form['heure_fin'] ?? '') !== '') {
        $parkingPropose = $parkingSaisi ?: (int) ($quota['parking_id'] ?? 0);
        if (!$quota || $parkingPropose !== (int) $quota['parking_id'] || $lieu !== $existant['lieu']) {
            $lieu = enregistrerParkingPropose($db, $parkingPropose, (int) ($form['localite_id'] ?? 0), $lieu);
        }
        $fin = (string) ($form['date_fin'] ?? '') . 'T' . (string) ($form['heure_fin'] ?? '');
        $dateFin = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $fin);
        if (!$dateFin || $dateFin->format('Y-m-d\TH:i') !== $fin || $dateFin <= $debut) {
            throw new DomainException('La date et l’heure de fin doivent suivre le début.');
        }
        $dateFinSql = $dateFin->format('Y-m-d H:i:s');
        if ($quota && $planSaisi) {
            $actuelles = requete($db, "SELECT CONCAT(niveau, ':', numero) FROM places_evenement WHERE quota_id=? ORDER BY niveau,numero FOR UPDATE", [$quota['id']])->fetchAll(PDO::FETCH_COLUMN);
            if (implode(',', $actuelles) !== ($form['plan_initial'] ?? null)) {
                throw new DomainException('Le plan a changé entre-temps. Vérifiez les places avant de réessayer.');
            }
            $capacite = remplacerPlacesEvenement($db, $quota, $codesPlan, $parkingPropose, $debut, $dateFin);
        } elseif ($quota) {
            deplacerQuotaEvenement($db, $quota, $parkingPropose, $debut, $dateFin);
        } elseif ($premieresPlaces && $existant['statut'] !== 'publie') {
            $capacite = count($codesPlan);
        }
    }
    $infosPubliques = [];
    foreach (['description' => 700, 'organisateur_public' => 100, 'infos_pratiques' => 400] as $champ => $limite) {
        $texte = $form[$champ] ?? $existant[$champ] ?? '';
        if (!is_string($texte) || mb_strlen(trim($texte)) > $limite) {
            throw new DomainException("Vérifiez les informations publiques (maximum $limite caractères pour ce champ).");
        }
        $infosPubliques[] = masquerInsultes(trim($texte));
    }
    $ancienne = $existant['image_url'] ?? '';
    $image = imageEvenement($form, $fichier, (string) $ancienne);
    $options = optionsPubliquesEvenement($form, $existant ?: []);
    $credit = is_string($form['credit_photo'] ?? null) && strlen($form['credit_photo']) < 4096
        ? json_decode($form['credit_photo'], true) : null;
    if (is_array($credit) && ($credit['url'] ?? null) === $image
        && urlPhotoCommons($image)
        && is_string($credit['source'] ?? null) && str_starts_with($credit['source'], 'https://commons.wikimedia.org/')
        && is_string($credit['auteur'] ?? null) && is_string($credit['licence'] ?? null)) {
        $options['credit_photo'] = [
            'source'=>$credit['source'], 'auteur'=>mb_substr($credit['auteur'], 0, 180),
            'licence'=>mb_substr($credit['licence'], 0, 40),
            'licence_url'=>is_string($credit['licence_url'] ?? null) && preg_match('~^https?://creativecommons\.org/licenses/~', $credit['licence_url'])
                ? $credit['licence_url'] : '',
        ];
    } elseif ($image !== $ancienne) {
        unset($options['credit_photo']);
    }
    $infosPubliques[] = json_encode($options, JSON_THROW_ON_ERROR);
    $valeurs = [$titre, $lieu, $debut->format('Y-m-d H:i:s'), $capacite, $statut, $image];
    if (!$id) {
        requete($db, 'INSERT INTO evenements (titre, lieu, date_debut, capacite, statut, image_url, propose_par, date_fin, parking_propose_id, categorie, adresse_lieu, latitude_lieu, longitude_lieu, description, organisateur_public, infos_pratiques, options_publiques) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [...$valeurs, $proposePar, $dateFinSql, $parkingPropose, $categorie, $adresse, $pointValide ? $latitude : null, $pointValide ? $longitude : null, ...$infosPubliques]);
        return;
    }
    $confirmees = requete($db, "SELECT COALESCE(SUM(quantite),0) FROM reservations WHERE evenement_id = ? AND statut = 'confirmee'", [$id])->fetchColumn();
    if ($statut === 'publie' && $capacite < (int) $confirmees) {
        throw new DomainException('La capacité est inférieure aux réservations confirmées.');
    }
    requete($db, 'UPDATE evenements SET titre=?, lieu=?, date_debut=?, capacite=?, statut=?, image_url=?, date_fin=?, parking_propose_id=?, categorie=?, adresse_lieu=?, latitude_lieu=?, longitude_lieu=?, description=?, organisateur_public=?, infos_pratiques=?, options_publiques=? WHERE id=?', [...$valeurs, $dateFinSql, $parkingPropose, $categorie, $adresse, $pointValide ? $latitude : null, $pointValide ? $longitude : null, ...$infosPubliques, $id]);
    if ($premieresPlaces) creerQuota($db, $id, ['niveau' => 0, 'places' => $codesPlan]);

    if ($statut !== 'publie') {
        requete($db, 'UPDATE places_evenement p JOIN reservations r ON r.id=p.reservation_id
            SET p.reservation_id=NULL, p.invite=NULL WHERE r.evenement_id=?', [$id]);
        requete($db, "UPDATE reservations SET statut='annulee', offre_jusqua=NULL WHERE evenement_id=? AND statut IN ('confirmee', 'en_attente')", [$id]);
    } else {
        promouvoirListeAttente($db, $id);
    }
}

function refuserEvenement(PDO $db, int $id, string $motif): void
{
    $motif=masquerInsultes($motif);
    $motif = trim($motif);
    if ($motif === '' || mb_strlen($motif) > 500) throw new DomainException('Saisissez un motif de 500 caractères maximum.');
    $modification = requete($db, "UPDATE evenements SET statut='brouillon',motif_refus=? WHERE id=? AND statut='a_valider' AND propose_par IS NOT NULL", [$motif,$id]);
    if (!$modification->rowCount()) throw new DomainException('Cette proposition n’est plus en attente.');
}

// L’organisateur change d’avis avant la réponse de l’administrateur. Ses places de parking sont libérées
// et la proposition quitte sa liste : un événement annulé sans places n’y est plus affiché.
function retirerProposition(PDO $db, int $id, string $compte): void
{
    $retrait = requete($db, "UPDATE evenements SET statut='annule' WHERE id=? AND propose_par=? AND statut='a_valider'", [$id, $compte]);
    if (!$retrait->rowCount()) throw new DomainException('Cette proposition n’est plus en attente. Vérifiez son état ci-dessous.');
    requete($db, 'DELETE FROM quotas_parking WHERE evenement_id=?', [$id]);
}

// Parking, nombre de places gardées et prix de chaque proposition d’un organisateur.
function suiviPropositions(PDO $db, string $compte): array
{
    $suivi = [];
    foreach (requete($db, 'SELECT e.id, e.lieu, p.id AS parking_id, p.nom, p.ville, q.total_millimes AS total,
            (SELECT COUNT(*) FROM places_evenement s WHERE s.quota_id=q.id) AS places
        FROM evenements e LEFT JOIN quotas_parking q ON q.evenement_id=e.id
        JOIN parkings_demo p ON p.id=COALESCE(q.parking_id, e.parking_propose_id) WHERE e.propose_par=?', [$compte]) as $ligne) {
        $nom = nomAfficheParking((int) $ligne['parking_id'], ['nom' => $ligne['nom'], 'ville' => $ligne['ville'] ?: $ligne['lieu']]);
        $prefixe = $ligne['lieu'] . ' · ';
        $ligne['nom'] = str_starts_with($nom, $prefixe) ? substr($nom, strlen($prefixe)) : $nom;
        $suivi[$ligne['id']] = $ligne;
    }
    return $suivi;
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
