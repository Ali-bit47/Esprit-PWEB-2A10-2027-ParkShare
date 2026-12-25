<?php

class ReservationModel
{
    public const DUREES = [1, 2, 3, 4, 6, 8, 12, 24];
    public const ARRIVEE_AVANCE = 1800;

    private int $id = 0;
    private string $reference = '';
    private int $placeId = 0;
    private int $userId = 0;
    private string $nomClient = '';
    private string $email = '';
    private string $telephone = '';
    private string $plaque = '';
    private string $debut = '';
    private string $fin = '';
    private float $prixTotal = 0.0;
    private string $statut = 'confirmee';
    private string $createdAt = '';
    private ?string $arriveeLe = null;
    private int $parkingId = 0;
    private string $parkingNom = '';
    private string $adresse = '';
    private string $quartier = '';
    private string $ville = '';
    private ?int $ownerId = null;
    private string $numero = '';
    private string $placeType = 'standard';

    public static function fromRow(array $r): self
    {
        $m = new self();
        $m->id         = (int) ($r['id'] ?? 0);
        $m->reference  = (string) ($r['reference'] ?? '');
        $m->placeId    = (int) ($r['place_id'] ?? 0);
        $m->userId     = (int) ($r['user_id'] ?? 0);
        $m->nomClient  = (string) ($r['nom_client'] ?? '');
        $m->email      = (string) ($r['email'] ?? '');
        $m->telephone  = (string) ($r['telephone'] ?? '');
        $m->plaque     = (string) ($r['plaque'] ?? '');
        $m->debut      = (string) ($r['debut'] ?? '');
        $m->fin        = (string) ($r['fin'] ?? '');
        $m->prixTotal  = (float) ($r['prix_total'] ?? 0);
        $m->statut     = (string) ($r['statut'] ?? 'confirmee');
        $m->createdAt  = (string) ($r['created_at'] ?? '');
        $m->arriveeLe  = isset($r['arrivee_le']) && $r['arrivee_le'] !== '' ? (string) $r['arrivee_le'] : null;
        $m->parkingId  = (int) ($r['parking_id'] ?? 0);
        $m->parkingNom = (string) ($r['parking_nom'] ?? '');
        $m->adresse    = (string) ($r['adresse'] ?? '');
        $m->quartier   = (string) ($r['quartier'] ?? '');
        $m->ville      = (string) ($r['ville'] ?? '');
        $m->ownerId    = isset($r['owner_id']) ? (int) $r['owner_id'] : null;
        $m->numero     = (string) ($r['numero'] ?? '');
        $m->placeType  = (string) ($r['place_type'] ?? 'standard');
        return $m;
    }

    public function getId(): int { return $this->id; }
    public function getReference(): string { return $this->reference; }
    public function getShortRef(): string { return strtoupper(substr($this->reference, 0, 8)); }
    public function getPlaceId(): int { return $this->placeId; }
    public function getUserId(): int { return $this->userId; }
    public function getNomClient(): string { return $this->nomClient; }
    public function getEmail(): string { return $this->email; }
    public function getTelephone(): string { return $this->telephone; }
    public function getPlaque(): string { return $this->plaque; }
    public function getDebut(): string { return $this->debut; }
    public function getFin(): string { return $this->fin; }
    public function getPrixTotal(): float { return $this->prixTotal; }
    public function getStatut(): string { return $this->statut; }
    public function isConfirmee(): bool { return $this->statut === 'confirmee'; }
    public function isEnCours(): bool { return $this->isConfirmee() && self::timestamp($this->fin) > time(); }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getArriveeLe(): ?string { return $this->arriveeLe; }
    public function isArrivee(): bool { return $this->arriveeLe !== null; }
    public function canCancel(): bool { return $this->isEnCours() && !$this->isArrivee(); }
    public function hasStarted(): bool
    {
        return self::timestamp($this->debut) <= time();
    }

    public function isEditableBy(int $userId, bool $isAdmin): bool
    {
        return $this->canCancel() && ($isAdmin || $this->userId === $userId);
    }

    public function isDeletableBy(int $userId, bool $isAdmin): bool
    {
        return $isAdmin || ($this->userId === $userId && !$this->isEnCours());
    }

    public function getDureeHeures(): int
    {
        return (int) round((self::timestamp($this->fin) - self::timestamp($this->debut)) / 3600);
    }

    public function hasQr(): bool
    {
        return in_array($this->getEtatArrivee(), ['ok', 'tot'], true);
    }

    public function isVisibleBy(int $userId, bool $isAdmin): bool
    {
        return $isAdmin || $this->userId === $userId || $this->isScannableBy($userId, false);
    }

    public function isScannableBy(int $userId, bool $isAdmin): bool
    {
        return $isAdmin || ($this->ownerId !== null && $this->ownerId === $userId);
    }

    public function getMessageRefus(): string
    {
        return match ($this->getEtatArrivee()) {
            'arrivee' => 'Cette arrivée a déjà été validée.',
            'annulee' => 'Cette réservation a été annulée.',
            'expiree' => 'Cette réservation est terminée.',
            'tot' => 'Trop tôt : l’arrivée peut être validée 30 minutes avant le début.',
            default => 'Validation impossible.',
        };
    }

    public function getEtatArrivee(): string
    {
        if (!$this->isConfirmee()) {
            return 'annulee';
        }
        if ($this->isArrivee()) {
            return 'arrivee';
        }
        $now = time();
        if (self::timestamp($this->fin) <= $now) {
            return 'expiree';
        }
        return self::timestamp($this->debut) - self::ARRIVEE_AVANCE > $now ? 'tot' : 'ok';
    }
    public function getParkingId(): int { return $this->parkingId; }
    public function getParkingNom(): string { return $this->parkingNom; }
    public function getAdresse(): string { return $this->adresse; }
    public function getQuartier(): string { return $this->quartier; }
    public function getVille(): string { return $this->ville; }
    public function getOwnerId(): ?int { return $this->ownerId; }
    public function getNumero(): string { return $this->numero; }
    public function getPlaceType(): string { return $this->placeType; }
    public function getPlaceTypeLabel(): string { return PlaceSpot::TYPES[$this->placeType] ?? $this->placeType; }
    public function getPrixTotalFormate(): string { return PlaceModel::money($this->prixTotal); }

    private static function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/[\s.\-]/', '', trim($phone));
        return preg_replace('/^(\+216|00216)/', '', $phone);
    }

    private static function timestamp(string $datetime): int
    {
        return (new DateTimeImmutable($datetime, self::tz()))->getTimestamp();
    }

    private static function db(): PDO
    {
        return Database::getConnexion();
    }

    public static function tz(): DateTimeZone
    {
        return new DateTimeZone('Africa/Tunis');
    }

    public static function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', self::tz());
    }

    public static function creneau(array $src): array
    {
        $errors = [];
        $now = self::now();
        $next = $now->modify('+1 hour')->setTime((int) $now->modify('+1 hour')->format('H'), 0);

        $date = trim((string) (is_scalar($src['date'] ?? null) ? $src['date'] : ''));
        $heure = trim((string) (is_scalar($src['heure'] ?? null) ? $src['heure'] : ''));
        $duree = (int) (is_scalar($src['duree'] ?? null) ? $src['duree'] : 3);

        if ($date === '' && $heure === '') {
            $date = $next->format('d/m/Y');
            $heure = $next->format('H:i');
        } elseif ($heure === '') {
            $heure = $date === $next->format('d/m/Y') ? $next->format('H:i') : '08:00';
        } elseif ($date === '') {
            $date = $now->format('d/m/Y');
        }
        if (!in_array($duree, self::DUREES, true)) {
            $errors['duree'] = 'Durée invalide.';
            $duree = 3;
        }

        $debut = null;
        $d = DateTimeImmutable::createFromFormat('!d/m/Y', $date, self::tz());
        if (!$d || $d->format('d/m/Y') !== $date) {
            $errors['date'] = 'Date invalide : format JJ/MM/AAAA.';
        } elseif (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $heure)) {
            $errors['heure'] = 'Heure invalide : format HH:MM.';
        } else {
            [$h, $m] = array_map('intval', explode(':', $heure));
            $debut = $d->setTime($h, $m);
            if ($debut < $now->modify('-5 minutes')) {
                $errors['date'] = 'Le début ne peut pas être dans le passé.';
            } elseif ($debut > $now->modify('+90 days')) {
                $errors['date'] = 'Réservation possible jusqu’à 90 jours à l’avance.';
            }
        }
        $fin = $debut ? $debut->modify("+$duree hours") : null;

        return ['debut' => $debut, 'fin' => $fin, 'date' => $date, 'heure' => $heure, 'duree' => $duree, 'errors' => $errors];
    }

    public static function validate(array $in): array
    {
        $v = static fn (string $k): string => is_string($in[$k] ?? null) ? trim($in[$k]) : '';
        $errors = [];

        $nom = $v('nom_client');
        if (mb_strlen($nom) < 3 || mb_strlen($nom) > 100 || !preg_match("/^[\p{L}\s'’\-]+$/u", $nom)) {
            $errors['nom_client'] = 'Le nom doit contenir de 3 à 100 lettres (espaces, apostrophes et tirets acceptés).';
        }
        $email = $v('email');
        if ($email === '' || mb_strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Adresse email invalide (exemple : nom@domaine.tn).';
        }
        $tel = self::normalizePhone($v('telephone'));
        if (!preg_match('/^[234579]\d{7}$/', $tel)) {
            $errors['telephone'] = 'Numéro tunisien invalide : 8 chiffres (exemple : 22 123 456).';
        }
        $plaque = strtoupper($v('plaque'));
        if (!preg_match('/^[A-Z0-9\- ]{4,15}$/', $plaque)) {
            $errors['plaque'] = 'Plaque invalide : 4 à 15 caractères (lettres, chiffres, tiret).';
        }
        $placeId = (int) ($in['place_id'] ?? 0);
        if ($placeId < 1) {
            $errors['place_id'] = 'Choisissez votre place sur le plan.';
        }
        return [$errors, [
            'nom' => $nom, 'email' => $email, 'tel' => $tel, 'telephone' => $v('telephone'), 'plaque' => $plaque, 'place_id' => $placeId,
        ]];
    }

    public static function coordonnees(int $userId): array
    {
        $st = self::db()->prepare('SELECT prenom, nom, email, telephone FROM users WHERE id = :id');
        $st->execute(['id' => $userId]);
        $u = $st->fetch() ?: [];
        return [
            'nom_client' => trim(($u['prenom'] ?? '') . ' ' . ($u['nom'] ?? '')),
            'email' => (string) ($u['email'] ?? ''), 'telephone' => (string) ($u['telephone'] ?? ''), 'plaque' => '',
        ];
    }

    public static function book(PlaceModel $parking, int $placeId, DateTimeImmutable $debut, DateTimeImmutable $fin, int $userId, array $c): string
    {
        $db = self::db();
        $lock = $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
        $d = $debut->format('Y-m-d H:i:s');
        $f = $fin->format('Y-m-d H:i:s');

        $db->beginTransaction();
        try {
            $st = $db->prepare('SELECT id FROM parkings WHERE id = :id' . $lock);
            $st->execute(['id' => $parking->getId()]);

            $st = $db->prepare("SELECT id, numero, prix_heure FROM places_parking WHERE id = :id AND parking_id = :p AND statut = 'actif'");
            $st->execute(['id' => $placeId, 'p' => $parking->getId()]);
            $place = $st->fetch();
            if (!$place) {
                throw new RuntimeException('Cette place n’est pas disponible. Choisissez-en une autre sur le plan.');
            }

            $st = $db->prepare(
                "SELECT COUNT(*) FROM reservations_parking WHERE place_id = :id AND statut = 'confirmee' AND debut < :fin AND fin > :debut"
            );
            $st->execute(['id' => $placeId, 'fin' => $f, 'debut' => $d]);
            if ((int) $st->fetchColumn() > 0) {
                throw new RuntimeException('La place ' . $place['numero'] . ' vient d’être réservée par quelqu’un d’autre. Choisissez-en une autre.');
            }

            $tarif = $place['prix_heure'] !== null ? (float) $place['prix_heure'] : $parking->getPrixHeure();
            $total = round($tarif * ($fin->getTimestamp() - $debut->getTimestamp()) / 3600, 2);
            $ref = bin2hex(random_bytes(8));
            $db->prepare(
                'INSERT INTO reservations_parking (reference, place_id, user_id, nom_client, email, telephone, plaque, debut, fin, prix_total)
                 VALUES (:ref, :place, :user, :nom, :email, :tel, :plaque, :debut, :fin, :prix)'
            )->execute([
                'ref' => $ref, 'place' => $placeId, 'user' => $userId, 'nom' => $c['nom'], 'email' => $c['email'],
                'tel' => $c['tel'], 'plaque' => $c['plaque'], 'debut' => $d, 'fin' => $f, 'prix' => number_format($total, 2, '.', ''),
            ]);
            $db->commit();
            return $ref;
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    public static function cancel(int $id): bool
    {
        $st = self::db()->prepare(
            "UPDATE reservations_parking SET statut = 'annulee'
             WHERE id = :id AND statut = 'confirmee' AND arrivee_le IS NULL AND fin > :now"
        );
        $st->execute(['id' => $id, 'now' => self::now()->format('Y-m-d H:i:s')]);
        return $st->rowCount() > 0;
    }

    public static function modifier(self $r, ?DateTimeImmutable $debut, ?DateTimeImmutable $fin, array $c): void
    {
        $db = self::db();
        $lock = $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
        $db->beginTransaction();
        try {
            $st = $db->prepare('SELECT id FROM parkings WHERE id = :id' . $lock);
            $st->execute(['id' => $r->parkingId]);

            $d = $debut ?? new DateTimeImmutable($r->debut, self::tz());
            $f = $fin ?? new DateTimeImmutable($r->fin, self::tz());
            $changed = $d->format('Y-m-d H:i:s') !== $r->debut || $f->format('Y-m-d H:i:s') !== $r->fin;

            $total = $r->prixTotal;
            if ($changed) {
                $st = $db->prepare(
                    "SELECT COUNT(*) FROM reservations_parking
                     WHERE place_id = :p AND id <> :id AND statut = 'confirmee' AND debut < :fin AND fin > :debut"
                );
                $st->execute(['p' => $r->placeId, 'id' => $r->id, 'fin' => $f->format('Y-m-d H:i:s'), 'debut' => $d->format('Y-m-d H:i:s')]);
                if ((int) $st->fetchColumn() > 0) {
                    throw new RuntimeException('La place ' . $r->numero . ' est déjà réservée sur ce nouveau créneau : choisissez un autre horaire.');
                }
                $st = $db->prepare(
                    'SELECT COALESCE(pl.prix_heure, p.prix_heure) FROM places_parking pl JOIN parkings p ON p.id = pl.parking_id WHERE pl.id = :id'
                );
                $st->execute(['id' => $r->placeId]);
                $total = round((float) $st->fetchColumn() * ($f->getTimestamp() - $d->getTimestamp()) / 3600, 2);
            }

            $up = $db->prepare(
                "UPDATE reservations_parking
                 SET nom_client = :nom, email = :email, telephone = :tel, plaque = :plaque, debut = :debut, fin = :fin, prix_total = :prix
                 WHERE id = :id AND statut = 'confirmee' AND arrivee_le IS NULL"
            );
            $up->execute([
                'nom' => $c['nom'], 'email' => $c['email'], 'tel' => $c['tel'], 'plaque' => $c['plaque'],
                'debut' => $d->format('Y-m-d H:i:s'), 'fin' => $f->format('Y-m-d H:i:s'),
                'prix' => number_format($total, 2, '.', ''), 'id' => $r->id,
            ]);
            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    public static function supprimer(int $id): bool
    {
        $st = self::db()->prepare('DELETE FROM reservations_parking WHERE id = :id');
        $st->execute(['id' => $id]);
        return $st->rowCount() > 0;
    }

    public static function validerArrivee(int $id): bool
    {
        $now = self::now();
        $st = self::db()->prepare(
            "UPDATE reservations_parking SET arrivee_le = :now
             WHERE id = :id AND statut = 'confirmee' AND arrivee_le IS NULL AND fin > :now2 AND debut <= :limite"
        );
        $st->execute([
            'now' => $now->format('Y-m-d H:i:s'), 'now2' => $now->format('Y-m-d H:i:s'), 'id' => $id,
            'limite' => $now->modify('+' . self::ARRIVEE_AVANCE . ' seconds')->format('Y-m-d H:i:s'),
        ]);
        return $st->rowCount() > 0;
    }

    public static function referenceFromCode(string $code): ?string
    {
        $clean = strtolower(preg_replace('/[\s\-]+/', '', $code) ?? '');
        return preg_match('/^[a-f0-9]{16}$/', $clean) === 1 ? $clean : null;
    }

    public static function findByRef(string $ref): ?self
    {
        if (!preg_match('/^[a-f0-9]{16}$/', $ref)) {
            return null;
        }
        return self::query('WHERE r.reference = :ref', ['ref' => $ref])[0] ?? null;
    }

    public static function forUser(int $userId): array
    {
        return self::query('WHERE r.user_id = :u', ['u' => $userId]);
    }

    public static function forOwner(int $ownerId): array
    {
        return self::query('WHERE p.owner_id = :o', ['o' => $ownerId]);
    }

    public static function all(): array
    {
        return self::query('', []);
    }

    private static function query(string $where, array $params): array
    {
        $st = self::db()->prepare(
            "SELECT r.*, pl.numero, pl.type AS place_type, p.id AS parking_id, p.nom AS parking_nom, p.adresse, p.quartier, p.ville, p.owner_id
             FROM reservations_parking r
             JOIN places_parking pl ON pl.id = r.place_id
             JOIN parkings p ON p.id = pl.parking_id
             $where ORDER BY r.debut DESC LIMIT 200"
        );
        $st->execute($params);
        return array_map([self::class, 'fromRow'], $st->fetchAll());
    }
}
