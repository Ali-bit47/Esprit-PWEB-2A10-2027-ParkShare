<?php

declare(strict_types=1);

function nomNiveau(int $niveau): string
{
    return $niveau ? 'Étage ' . $niveau : 'RDC';
}

function nomPlace(int $numero): string
{
    return chr(65 + intdiv($numero - 1, 10)) . sprintf('%02d', (($numero - 1) % 10) + 1);
}

function placesBloquees(PDO $db, int $parking, string $debut, string $fin): array
{
    $lignes = requete($db, 'SELECT p.niveau, p.numero FROM places_evenement p
        JOIN quotas_parking q ON q.id=p.quota_id WHERE q.parking_id=? AND q.debut < ? AND q.fin > ?',
        [$parking, $fin, $debut])->fetchAll();
    $bloquees = [];
    foreach ($lignes as $ligne) {
        $bloquees[$ligne['niveau']][$ligne['numero']] = true;
    }
    return $bloquees;
}

function creerQuota(PDO $db, int $id, array $form): void
{
    $event = requete($db, 'SELECT * FROM evenements WHERE id=? FOR UPDATE', [$id])->fetch();
    if (!$event || !in_array($event['statut'], ['publie', 'a_valider', 'brouillon'], true) || strtotime($event['date_debut']) <= time()) {
        throw new DomainException('Choisissez un événement à venir.');
    }
    if (requete($db, 'SELECT id FROM quotas_parking WHERE evenement_id=?', [$id])->fetchColumn()) {
        throw new DomainException('Un quota existe déjà pour cet événement.');
    }
    $parkingId = (int) ($event['parking_propose_id'] ?? $form['parking'] ?? 0);
    $parking = requete($db, 'SELECT * FROM parkings_demo WHERE id=? FOR UPDATE', [$parkingId])->fetch();
    $niveau = filter_var($form['niveau'] ?? null, FILTER_VALIDATE_INT);
    $places = $form['places'] ?? null;
    $fin = isset($event['date_fin']) ? str_replace(' ', 'T', substr($event['date_fin'], 0, 16)) : (string) ($form['fin'] ?? '');
    $dateFin = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $fin);
    if (!$parking || $niveau === false || $niveau < 0 || $niveau >= $parking['niveaux']
        || !$dateFin || $dateFin->format('Y-m-d\TH:i') !== $fin
        || $dateFin->format('Y-m-d H:i:s') <= $event['date_debut']) {
        throw new DomainException('Vérifiez le parking, l’étage et l’heure de fin.');
    }
    if (!is_array($places) || !$places || count($places) > 60) {
        throw new DomainException('Sélectionnez au moins une place sur le plan.');
    }
    $numeros = filter_var_array($places, FILTER_VALIDATE_INT);
    if (array_filter($numeros, static fn($numero) => $numero < 1 || $numero > 60)
        || count(array_unique($numeros)) !== count($numeros)) {
        throw new DomainException('La sélection contient des places invalides.');
    }
    $nombre = count($numeros);
    $finSql = $dateFin->format('Y-m-d H:i:s');
    $bloquees = placesBloquees($db, (int) $parking['id'], $event['date_debut'], $finSql);
    if (array_intersect($numeros, array_keys($bloquees[$niveau] ?? []))) {
        throw new DomainException('Une place sélectionnée vient d’être réservée. Choisissez les places encore libres.');
    }
    requete($db, 'INSERT INTO quotas_parking (evenement_id,parking_id,debut,fin,lien) VALUES (?,?,?,?,?)',
        [$id,$parking['id'],$event['date_debut'],$finSql,bin2hex(random_bytes(24))]);
    $quota = (int) $db->lastInsertId();
    if ($event['parking_propose_id'] !== null && in_array($event['statut'], ['a_valider','brouillon'], true)) {
        requete($db, 'UPDATE evenements SET capacite=? WHERE id=?', [$nombre, $id]);
    }
    $insert = $db->prepare('INSERT INTO places_evenement (quota_id,niveau,numero) VALUES (?,?,?)');
    foreach ($numeros as $numero) {
        $insert->execute([$quota,$niveau,$numero]);
    }
}

function attribuerPlace(PDO $db, array $quota, string $cle, array $form): void
{
    $nom = trim((string) ($form['invite'] ?? ''));
    if ($nom === '' || mb_strlen($nom) > 100) {
        throw new DomainException('Saisissez votre nom (100 caractères maximum).');
    }
    if (requete($db, 'SELECT numero FROM places_evenement WHERE quota_id=? AND cle_invite=?',
        [$quota['id'],$cle])->fetchColumn()) {
        throw new DomainException('Vous avez déjà une place pour cet événement.');
    }
    $stmt = requete($db, 'UPDATE places_evenement SET invite=?, cle_invite=?
        WHERE quota_id=? AND niveau=? AND numero=? AND cle_invite IS NULL',
        [$nom,$cle,$quota['id'],(int) ($form['niveau'] ?? -1),(int) ($form['numero'] ?? 0)]);
    if (!$stmt->rowCount()) {
        throw new DomainException('Cette place est indisponible. Choisissez-en une autre.');
    }
}

function lieuNormalise(string $lieu): string
{
    $lieu = mb_strtolower(trim($lieu));
    $lieu = strtr($lieu, ['é'=>'e','è'=>'e','ê'=>'e','à'=>'a','â'=>'a','î'=>'i','ï'=>'i','ô'=>'o','û'=>'u','ç'=>'c']);
    return str_replace('ariena', 'ariana', $lieu);
}

function localitesTunisie(): array
{
    return json_decode(file_get_contents(dirname(__DIR__) . '/public/lieux-tunisie.json'), true, 512, JSON_THROW_ON_ERROR);
}

function localiteParking(int $id): ?array
{
    foreach (localitesTunisie() as $ville) {
        if ($ville['id'] === $id) return $ville;
    }
    return null;
}

function correspondLocalite(string $lieu, array $ville): bool
{
    $normaliser = static fn(string $texte): string => preg_replace('/[^\p{L}\p{N}]+/u', '', lieuNormalise($texte));
    $recherche = $normaliser($lieu);
    foreach ([$ville['nom'], ...$ville['alias']] as $nom) {
        if ($recherche !== '' && $recherche === $normaliser($nom)) return true;
    }
    return false;
}

function catalogueParking(PDO $db, array $ville): array
{
    $parkings = [];
    foreach (requete($db, 'SELECT id,nom,niveaux,ville FROM parkings_demo WHERE id < 200000000 AND ville IS NOT NULL')->fetchAll() as $parking) {
        if (correspondLocalite($parking['ville'], $ville)) $parkings[] = $parking;
    }
    $total = max(count($parkings), 1 + $ville['id'] % 10);
    for ($i = count($parkings); $i < $total; $i++) {
        $niveaux = ($i % 3 === 1) ? 3 : 1;
        $parkings[] = [
            'id' => 200000000 + $ville['id'] * 10 + $i,
            'nom' => nomParkingCatalogue($ville['nom'], $i),
            'niveaux' => $niveaux, 'ville' => $ville['nom'],
        ];
    }
    return $parkings;
}

function nomParkingCatalogue(string $lieu, int $index): string
{
    $noms = ['Le Parvis', 'Les Terrasses', 'Les Oliviers', 'L’Esplanade', 'Les Arcades',
        'Le Belvédère', 'Le Jardin', 'La Galerie', 'Les Palmiers', 'La Promenade'];
    return $lieu . ' · Parking ' . $noms[$index];
}

function illustrationParking(int $id, int $niveaux): string
{
    $type = $niveaux > 1 ? 'interieur' : 'exterieur';
    $variante = $id >= 200000000
        ? (intdiv($id - 200000000, 10) + $id % 10) % 5
        : $id % 5;
    return 'images/parkings/' . $type . '-' . ($variante + 1) . '.jpg';
}

function nomAfficheParking(int $id, array $parking): string
{
    if ($id >= 200000000) {
        return nomParkingCatalogue($parking['ville'], ($id - 200000000) % 10);
    }
    return match ($id) {
        1 => 'Tunis · Parking Le Parvis',
        2 => 'Tunis · Parking Les Terrasses',
        default => str_replace([' · extérieur', ' · à étages'], '', $parking['nom']),
    };
}

function descriptionParking(int $niveaux): string
{
    return $niveaux > 1
        ? 'Intérieur · RDC + ' . ($niveaux - 1) . ' étage' . ($niveaux > 2 ? 's' : '')
        : 'Extérieur · 1 niveau au sol';
}

function enregistrerParkingPropose(PDO $db, int $id, int $localiteId, string $lieu): string
{
    if (!$localiteId && $id < 200000000) {
        $ville = requete($db, 'SELECT ville FROM parkings_demo WHERE id=?', [$id])->fetchColumn();
        if ($ville && str_contains(lieuNormalise($lieu), lieuNormalise($ville))) return $lieu;
    }
    $ville = localiteParking($localiteId);
    if ($ville && correspondLocalite($lieu, $ville)) {
        foreach (catalogueParking($db, $ville) as $parking) {
            if ((int) $parking['id'] !== $id) continue;
            requete($db, 'INSERT IGNORE INTO parkings_demo (id,nom,niveaux,ville) VALUES (?,?,?,?)',
                [$id,$parking['nom'],$parking['niveaux'],$parking['ville']]);
            return $ville['nom'];
        }
    }
    throw new DomainException('Choisissez un parking de la localité sélectionnée.');
}
