<?php

class PlaceModel
{
    private const NAME_RE = "/^[\p{L}\p{N}\s'’.,\-\/()]+$/u";
    private const TUNIS = [36.8065, 10.1815];

    public const TYPES = [
        'couvert'    => 'Place couverte',
        'exterieur'  => 'Extérieur',
        'garage'     => 'Garage fermé',
        'entreprise' => 'Entreprise',
    ];

    private int $id = 0;
    private ?int $ownerId = null;
    private string $nom = '';
    private string $adresse = '';
    private string $quartier = '';
    private string $ville = 'Tunis';
    private string $type = 'exterieur';
    private float $prixHeure = 0.0;
    private ?float $latitude = null;
    private ?float $longitude = null;
    private bool $garde = false;
    private string $description = '';
    private ?string $photo = null;
    private int $lignes = 0;
    private int $colonnes = 0;
    private array $rowLabels = [];
    private string $ownerNom = '';
    private int $nbPlaces = 0;
    private int $placesLibres = 0;
    private float $prixMin = 0.0;
    private float $prixMax = 0.0;
    private ?float $distanceKm = null;

    public static function fromRow(array $r): self
    {
        $p = new self();
        $p->id          = (int) ($r['id'] ?? 0);
        $p->ownerId     = isset($r['owner_id']) ? (int) $r['owner_id'] : null;
        $p->nom         = (string) ($r['nom'] ?? '');
        $p->adresse     = (string) ($r['adresse'] ?? '');
        $p->quartier    = (string) ($r['quartier'] ?? '');
        $p->ville       = (string) ($r['ville'] ?? 'Tunis');
        $p->type        = (string) ($r['type'] ?? 'exterieur');
        $p->prixHeure   = (float) ($r['prix_heure'] ?? 0);
        $p->latitude    = isset($r['latitude']) ? (float) $r['latitude'] : null;
        $p->longitude   = isset($r['longitude']) ? (float) $r['longitude'] : null;
        $p->garde       = !empty($r['garde']);
        $p->description = (string) ($r['description'] ?? '');
        $p->photo       = !empty($r['photo']) ? (string) $r['photo'] : null;
        $p->lignes      = (int) ($r['grille_lignes'] ?? 0);
        $p->colonnes    = (int) ($r['grille_colonnes'] ?? 0);
        $labels = json_decode((string) ($r['row_labels'] ?? ''), true);
        $p->rowLabels   = is_array($labels) ? array_map('strval', $labels) : [];
        $p->ownerNom    = (string) ($r['owner_nom'] ?? '');
        $p->nbPlaces    = (int) ($r['nb_places'] ?? 0);
        $p->placesLibres = (int) ($r['places_libres'] ?? 0);
        $p->prixMin     = (float) ($r['prix_min'] ?? $r['prix_heure'] ?? 0);
        $p->prixMax     = (float) ($r['prix_max'] ?? $r['prix_heure'] ?? 0);
        return $p;
    }

    public function getId(): int { return $this->id; }
    public function getOwnerId(): ?int { return $this->ownerId; }
    public function getNom(): string { return $this->nom; }
    public function getAdresse(): string { return $this->adresse; }
    public function getQuartier(): string { return $this->quartier; }
    public function getVille(): string { return $this->ville; }
    public function getType(): string { return $this->type; }
    public function getTypeLabel(): string { return self::TYPES[$this->type] ?? $this->type; }
    public function getPrixHeure(): float { return $this->prixHeure; }
    public function getLatitude(): ?float { return $this->latitude; }
    public function getLongitude(): ?float { return $this->longitude; }
    public function hasPosition(): bool { return $this->latitude !== null && $this->longitude !== null; }
    public function isGarde(): bool { return $this->garde; }
    public function getDescription(): string { return $this->description; }
    public function getPhoto(): ?string { return $this->photo; }
    public function getPhotoUrl(): ?string { return PhotoModel::url($this->photo); }
    public function getPrixHeureFormate(): string { return self::money($this->prixHeure); }
    public function getPrixMinFormate(): string { return self::money($this->prixMin); }
    public function getDistanceFormate(): ?string { return $this->distanceKm === null ? null : self::formatDistance($this->distanceKm); }
    public function getLignes(): int { return $this->lignes; }
    public function getColonnes(): int { return $this->colonnes; }
    public function hasPlan(): bool { return $this->lignes > 0 && $this->colonnes > 0; }
    public function getRowLabels(): array { return $this->rowLabels; }
    public function getOwnerNom(): string { return $this->ownerNom; }
    public function getNbPlaces(): int { return $this->nbPlaces; }
    public function getPlacesLibres(): int { return $this->placesLibres; }
    public function getPrixMin(): float { return $this->prixMin; }
    public function getPrixMax(): float { return $this->prixMax; }
    public function getDistanceKm(): ?float { return $this->distanceKm; }
    public function setDistanceKm(?float $km): void { $this->distanceKm = $km; }

    private static function db(): PDO
    {
        return Database::getConnexion();
    }

    public static function find(int $id): ?self
    {
        $st = self::db()->prepare('SELECT * FROM parkings WHERE id = :id');
        $st->execute(['id' => $id]);
        $row = $st->fetch();
        return $row ? self::fromRow($row) : null;
    }

    public static function listFor(?int $ownerId): array
    {
        $sql = 'SELECT p.*, u.prenom AS o_prenom, u.nom AS o_nom,
                       (SELECT COUNT(*) FROM places_parking pl WHERE pl.parking_id = p.id) AS nb_places
                FROM parkings p LEFT JOIN users u ON u.id = p.owner_id'
             . ($ownerId !== null ? ' WHERE p.owner_id = :o' : '') . ' ORDER BY p.nom ASC';
        $st = self::db()->prepare($sql);
        $st->execute($ownerId !== null ? ['o' => $ownerId] : []);
        $parkings = [];
        foreach ($st->fetchAll() as $row) {
            $row['owner_nom'] = trim(($row['o_prenom'] ?? '') . ' ' . ($row['o_nom'] ?? ''));
            $parkings[] = self::fromRow($row);
        }
        return $parkings;
    }

    public static function search(string $lieu, string $debut, string $fin, array $filters, string $tri, ?array $point): array
    {
        $like = '%' . addcslashes($lieu, '%_\\') . '%';
        $params = ['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like, 'fin' => $fin, 'debut' => $debut];

        $placeSql = '';
        if ($filters['types']) {
            $marks = [];
            foreach ($filters['types'] as $i => $t) {
                $marks[] = ":t$i";
                $params["t$i"] = $t;
            }
            $placeSql .= ' AND pl.type IN (' . implode(',', $marks) . ')';
        }
        if ($filters['prix_max'] !== null) {
            $placeSql .= ' AND COALESCE(pl.prix_heure, p.prix_heure) <= (:pmax + 0)';
            $params['pmax'] = number_format($filters['prix_max'], 2, '.', '');
        }
        $parkSql = '';
        if ($filters['couvert']) {
            $parkSql .= " AND p.type IN ('couvert','garage')";
        }
        if ($filters['garde']) {
            $parkSql .= ' AND p.garde = 1';
        }

        $st = self::db()->prepare(
            "SELECT p.*, COUNT(pl.id) AS places_libres,
                    MIN(COALESCE(pl.prix_heure, p.prix_heure)) AS prix_min,
                    MAX(COALESCE(pl.prix_heure, p.prix_heure)) AS prix_max
             FROM parkings p
             JOIN places_parking pl ON pl.parking_id = p.id AND pl.statut = 'actif'$placeSql
             WHERE (p.nom LIKE :q1 OR p.adresse LIKE :q2 OR p.quartier LIKE :q3 OR p.ville LIKE :q4)$parkSql
               AND NOT EXISTS (
                   SELECT 1 FROM reservations_parking r
                   WHERE r.place_id = pl.id AND r.statut = 'confirmee' AND r.debut < :fin AND r.fin > :debut)
             GROUP BY p.id
             ORDER BY prix_min ASC, p.nom ASC
             LIMIT 30"
        );
        $st->execute($params);
        $results = array_map([self::class, 'fromRow'], $st->fetchAll());

        $ref = $point ?? self::TUNIS;
        if ($tri === 'distance' || $point !== null) {
            foreach ($results as $p) {
                $p->setDistanceKm($p->hasPosition() ? self::distanceKm($ref[0], $ref[1], (float) $p->getLatitude(), (float) $p->getLongitude()) : null);
            }
        }
        if ($tri === 'distance') {
            usort($results, static function (self $a, self $b): int {
                $da = $a->getDistanceKm();
                $db = $b->getDistanceKm();
                if ($da === null || $db === null) {
                    return ($da === null) <=> ($db === null) ?: $a->getPrixMin() <=> $b->getPrixMin();
                }
                return ($da <=> $db) ?: ($a->getPrixMin() <=> $b->getPrixMin());
            });
        }
        return $results;
    }

    public static function homeData(): array
    {
        $rows = self::db()->query(
            "SELECT p.*, COUNT(pl.id) AS places_libres,
                    MIN(COALESCE(pl.prix_heure, p.prix_heure)) AS prix_min,
                    MAX(COALESCE(pl.prix_heure, p.prix_heure)) AS prix_max
             FROM parkings p
             JOIN places_parking pl ON pl.parking_id = p.id AND pl.statut = 'actif'
             GROUP BY p.id
             ORDER BY prix_min ASC, p.nom ASC
             LIMIT 30"
        )->fetchAll();
        $parkings = array_map([self::class, 'fromRow'], $rows);

        $markers = [];
        $total = 0;
        $sum = 0.0;
        foreach ($parkings as $i => $p) {
            $total += $p->getPlacesLibres();
            $sum += $p->getPrixMin();
            if ($p->hasPosition()) {
                $markers[] = [
                    'id' => $p->getId(), 'nom' => $p->getNom(), 'prix' => self::money($p->getPrixMin()),
                    'type' => $p->getTypeLabel(), 'quartier' => $p->getQuartier(), 'libres' => $p->getPlacesLibres(),
                    'dist' => null, 'garde' => $p->isGarde(), 'lat' => $p->getLatitude(), 'lng' => $p->getLongitude(),
                    'url' => url('reservation_new', ['id' => $p->getId()]), 'best' => $i === 0,
                ];
            }
        }
        return [
            'markers' => $markers, 'top' => array_slice($parkings, 0, 3), 'places' => $total,
            'parkings' => count($parkings), 'prix_moyen' => $parkings ? round($sum / count($parkings), 2) : null,
            'prix_moyen_fmt' => $parkings ? self::money(round($sum / count($parkings), 2)) : '—',
        ];
    }

    public static function validate(array $in): array
    {
        $v = static fn (string $k): string => is_string($in[$k] ?? null) ? trim($in[$k]) : '';
        $errors = [];

        $nom = $v('nom');
        if ($nom === '' || mb_strlen($nom) < 3 || mb_strlen($nom) > 120) {
            $errors['nom'] = 'Le nom doit contenir de 3 à 120 caractères.';
        } elseif (!preg_match(self::NAME_RE, $nom)) {
            $errors['nom'] = 'Le nom ne peut contenir que des lettres, chiffres et ponctuation simple.';
        }
        $adresse = $v('adresse');
        if (mb_strlen($adresse) < 5 || mb_strlen($adresse) > 200) {
            $errors['adresse'] = 'L’adresse doit contenir de 5 à 200 caractères.';
        }
        $quartier = $v('quartier');
        if (mb_strlen($quartier) < 2 || mb_strlen($quartier) > 100) {
            $errors['quartier'] = 'Le quartier doit contenir de 2 à 100 caractères.';
        }
        $ville = $v('ville');
        if (mb_strlen($ville) < 2 || mb_strlen($ville) > 80) {
            $errors['ville'] = 'La ville doit contenir de 2 à 80 caractères.';
        }
        $type = $v('type');
        if (!isset(self::TYPES[$type])) {
            $errors['type'] = 'Type de parking invalide.';
        }
        $prix = str_replace(',', '.', $v('prix_heure'));
        if (!is_numeric($prix) || (float) $prix < 0.1 || (float) $prix > 100) {
            $errors['prix_heure'] = 'Le tarif doit être un nombre entre 0,1 et 100 DT.';
        }

        $lat = str_replace(',', '.', $v('latitude'));
        $lng = str_replace(',', '.', $v('longitude'));
        if ($lat !== '' || $lng !== '') {
            if (!is_numeric($lat) || !is_numeric($lng)) {
                $errors['latitude'] = 'Position sur la carte invalide.';
            } elseif ((float) $lat < 30.0 || (float) $lat > 37.6 || (float) $lng < 7.4 || (float) $lng > 11.8) {
                $errors['latitude'] = 'La position doit se trouver en Tunisie.';
            }
        }
        $desc = $v('description');
        if (mb_strlen($desc) > 1000) {
            $errors['description'] = 'La description ne peut pas dépasser 1000 caractères.';
        }

        $hasPoint = $lat !== '' && $lng !== '' && !isset($errors['latitude']);
        return [$errors, [
            'nom' => $nom, 'adresse' => $adresse, 'quartier' => $quartier, 'ville' => $ville, 'type' => $type,
            'prix_heure' => isset($errors['prix_heure']) ? '0' : number_format((float) $prix, 2, '.', ''),
            'latitude' => $hasPoint ? number_format((float) $lat, 7, '.', '') : null,
            'longitude' => $hasPoint ? number_format((float) $lng, 7, '.', '') : null,
            'garde' => ($in['garde'] ?? '') === '1' ? 1 : 0,
            'description' => $desc !== '' ? $desc : null,
        ]];
    }

    public static function insert(?int $ownerId, array $d): int
    {
        $db = self::db();
        $st = $db->prepare(
            'INSERT INTO parkings (owner_id, nom, adresse, quartier, ville, type, prix_heure, latitude, longitude, garde, description, photo)
             VALUES (:owner, :nom, :adresse, :quartier, :ville, :type, :prix, :lat, :lng, :garde, :description, :photo)'
        );
        $st->execute([
            'owner' => $ownerId, 'nom' => $d['nom'], 'adresse' => $d['adresse'], 'quartier' => $d['quartier'],
            'ville' => $d['ville'], 'type' => $d['type'], 'prix' => $d['prix_heure'], 'lat' => $d['latitude'],
            'lng' => $d['longitude'], 'garde' => $d['garde'], 'description' => $d['description'], 'photo' => $d['photo'],
        ]);
        return (int) $db->lastInsertId();
    }

    public static function update(int $id, array $d): void
    {
        $st = self::db()->prepare(
            'UPDATE parkings SET nom = :nom, adresse = :adresse, quartier = :quartier, ville = :ville, type = :type,
             prix_heure = :prix, latitude = :lat, longitude = :lng, garde = :garde, description = :description, photo = :photo
             WHERE id = :id'
        );
        $st->execute([
            'nom' => $d['nom'], 'adresse' => $d['adresse'], 'quartier' => $d['quartier'], 'ville' => $d['ville'],
            'type' => $d['type'], 'prix' => $d['prix_heure'], 'lat' => $d['latitude'], 'lng' => $d['longitude'],
            'garde' => $d['garde'], 'description' => $d['description'], 'photo' => $d['photo'], 'id' => $id,
        ]);
    }

    public static function remove(int $id): void
    {
        self::db()->prepare('DELETE FROM parkings WHERE id = :id')->execute(['id' => $id]);
    }

    public static function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        return 2 * 6371.0088 * asin(min(1.0, sqrt($a)));
    }

    public static function formatDistance(float $km): string
    {
        return $km < 1 ? max(10, (int) (round($km * 100) * 10)) . ' m' : number_format($km, 1, ',', ' ') . ' km';
    }

    public static function money(float|string $amount): string
    {
        return rtrim(rtrim(number_format((float) $amount, 2, ',', ' '), '0'), ',') . ' DT';
    }
}
