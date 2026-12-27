<?php
/**
 * app/Models/PieceModel.php
 * Pièce de rechange en stock + règles métier pures (niveau de stock, validation), sans base de données.
 */

class PieceModel
{
    public const TYPE_IN  = 'entree';
    public const TYPE_OUT = 'sortie';

    public const TYPE_LABELS = [
        self::TYPE_IN  => 'Entrée',
        self::TYPE_OUT => 'Sortie',
    ];

    /** Niveau de stock : « ok », « alerte » (quantité <= seuil) ou « rupture » (quantité = 0). */
    public const LEVEL_LABELS = [
        'ok'      => 'En stock',
        'alerte'  => 'Stock bas',
        'rupture' => 'Rupture',
    ];

    public const MAX_QUANTITY = 1000000;

    private int $id = 0;
    private string $reference = '';
    private string $nom = '';
    private string $description = '';
    private int $quantite = 0;
    private int $seuilAlerte = 0;
    private float $prixUnitaire = 0.0;
    private string $emplacement = '';
    private string $createdAt = '';

    public function getId(): int { return $this->id; }
    public function getReference(): string { return $this->reference; }
    public function getNom(): string { return $this->nom; }
    public function getDescription(): string { return $this->description; }
    public function getQuantite(): int { return $this->quantite; }
    public function getSeuilAlerte(): int { return $this->seuilAlerte; }
    public function getPrixUnitaire(): float { return $this->prixUnitaire; }
    public function getEmplacement(): string { return $this->emplacement; }
    public function getCreatedAt(): string { return $this->createdAt; }

    public function getLevel(): string { return self::level($this->quantite, $this->seuilAlerte); }
    public function levelLabel(): string { return self::LEVEL_LABELS[$this->getLevel()]; }
    public function stockValue(): float { return $this->quantite * $this->prixUnitaire; }

    public static function level(int $quantity, int $threshold): string
    {
        if ($quantity <= 0) {
            return 'rupture';
        }
        return $quantity <= $threshold ? 'alerte' : 'ok';
    }

    /** Montant en dinars tunisiens (3 décimales) : 1 250,500 DT */
    public static function money(float $amount): string
    {
        return number_format($amount, 3, ',', "\u{202F}") . ' DT';
    }

    public static function fromArray(array $row): self
    {
        $p = new self();
        $p->id           = (int) ($row['id'] ?? 0);
        $p->reference    = (string) ($row['reference'] ?? '');
        $p->nom          = (string) ($row['nom'] ?? '');
        $p->description  = (string) ($row['description'] ?? '');
        $p->quantite     = (int) ($row['quantite'] ?? 0);
        $p->seuilAlerte  = (int) ($row['seuil_alerte'] ?? 0);
        $p->prixUnitaire = (float) ($row['prix_unitaire'] ?? 0);
        $p->emplacement  = (string) ($row['emplacement'] ?? '');
        $p->createdAt    = (string) ($row['created_at'] ?? '');
        return $p;
    }

    /** Entier positif ou nul écrit en chiffres uniquement, sinon null. */
    private static function parseInt(mixed $value): ?int
    {
        $value = trim((string) $value);
        return preg_match('/^\d{1,9}$/', $value) ? (int) $value : null;
    }

    /**
     * Valide le formulaire d'une pièce.
     * @param bool $withStock true à la création : la quantité de départ est demandée
     *                        (ensuite le stock ne change que par des mouvements).
     * @return array{0: array<string,string>, 1: array<string,mixed>} [erreurs, données nettoyées]
     */
    public static function validate(array $input, bool $withStock): array
    {
        $errors = [];
        $data = [
            'reference'    => strtoupper(trim((string) ($input['reference'] ?? ''))),
            'nom'          => trim((string) ($input['nom'] ?? '')),
            'description'  => trim((string) ($input['description'] ?? '')),
            'emplacement'  => trim((string) ($input['emplacement'] ?? '')),
            'quantite'     => 0,
            'seuil_alerte' => 0,
            'prix_unitaire' => '0.000',
        ];

        if (!preg_match('/^[A-Z0-9][A-Z0-9._-]{1,39}$/', $data['reference'])) {
            $errors['reference'] = 'Référence obligatoire : 2 à 40 caractères (lettres, chiffres, . _ -).';
        }
        $len = mb_strlen($data['nom']);
        if ($len < 2 || $len > 120) {
            $errors['nom'] = 'Le nom est obligatoire (2 à 120 caractères).';
        }
        if (mb_strlen($data['description']) > 500) {
            $errors['description'] = 'La description ne peut pas dépasser 500 caractères.';
        }
        if (mb_strlen($data['emplacement']) > 100) {
            $errors['emplacement'] = 'L’emplacement ne peut pas dépasser 100 caractères.';
        }

        $threshold = self::parseInt($input['seuil_alerte'] ?? '');
        if ($threshold === null || $threshold > self::MAX_QUANTITY) {
            $errors['seuil_alerte'] = 'Le seuil d’alerte doit être un nombre entier positif ou nul.';
        } else {
            $data['seuil_alerte'] = $threshold;
        }

        $price = str_replace([',', ' '], ['.', ''], trim((string) ($input['prix_unitaire'] ?? '')));
        if (!is_numeric($price) || (float) $price < 0 || (float) $price > 1000000) {
            $errors['prix_unitaire'] = 'Le prix doit être un montant positif ou nul, en dinars (ex : 42,500).';
        } else {
            $data['prix_unitaire'] = number_format((float) $price, 3, '.', '');
        }

        if ($withStock) {
            $quantity = self::parseInt($input['quantite'] ?? '');
            if ($quantity === null || $quantity > self::MAX_QUANTITY) {
                $errors['quantite'] = 'La quantité en stock doit être un nombre entier positif ou nul.';
            } else {
                $data['quantite'] = $quantity;
            }
        }
        return [$errors, $data];
    }

    /**
     * Valide un mouvement de stock (entrée ou sortie).
     * @return array{0: array<string,string>, 1: array<string,mixed>}
     */
    public static function validateMovement(array $input): array
    {
        $errors = [];
        $data = [
            'type'        => (string) ($input['type'] ?? ''),
            'quantite'    => 0,
            'commentaire' => trim((string) ($input['commentaire'] ?? '')),
        ];
        if (!isset(self::TYPE_LABELS[$data['type']])) {
            $errors['type'] = 'Choisissez entrée ou sortie.';
        }
        $quantity = self::parseInt($input['quantite'] ?? '');
        if ($quantity === null || $quantity < 1 || $quantity > self::MAX_QUANTITY) {
            $errors['quantite'] = 'La quantité doit être un nombre entier supérieur à 0.';
        } else {
            $data['quantite'] = $quantity;
        }
        if (mb_strlen($data['commentaire']) > 255) {
            $errors['commentaire'] = 'Le commentaire ne peut pas dépasser 255 caractères.';
        }
        return [$errors, $data];
    }

    /**
     * Sélection de pièces faite par le technicien pour une intervention : qty[id_pièce] = quantité.
     * Les lignes vides ou à 0 sont ignorées ; au moins une pièce est exigée.
     * @return array{0: array<string,string>, 1: array<int,int>} [erreurs, [id pièce => quantité]]
     */
    public static function validateSelection(array $input): array
    {
        $raw = $input['qty'] ?? [];
        if (!is_array($raw)) {
            return [['selection' => 'Sélection invalide.'], []];
        }
        $errors = [];
        $lines = [];
        foreach ($raw as $pieceId => $value) {
            if (is_array($value) || trim((string) $value) === '') {
                if (is_array($value)) {
                    $errors['selection'] = 'Les quantités doivent être des nombres entiers positifs.';
                }
                continue;
            }
            $id  = self::parseInt($pieceId);
            $qty = self::parseInt($value);
            if ($id === null || $id < 1 || $qty === null || $qty > self::MAX_QUANTITY) {
                $errors['selection'] = 'Les quantités doivent être des nombres entiers positifs.';
                continue;
            }
            if ($qty > 0) {
                $lines[$id] = $qty;
            }
        }
        if (!$errors && !$lines) {
            $errors['selection'] = 'Choisissez au moins une pièce (quantité supérieure à 0).';
        }
        return [$errors, $lines];
    }
}
