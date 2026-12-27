<?php
/**
 * app/Models/PieceRepository.php
 * Accès à la base pour le module Pièces de rechange et stock.
 *
 * Points d'optimisation et de fiabilité :
 *  - le stock n'est jamais écrit « à la main » : seul move() le modifie, avec l'historique, dans une transaction ;
 *  - une sortie est atomique : UPDATE ... WHERE quantite >= demandé. Deux techniciens ne peuvent pas
 *    consommer la dernière pièce en même temps, et le stock ne devient jamais négatif ;
 *  - indicateurs (références, ruptures, stock bas, valeur) calculés en une seule requête ;
 *  - SQL portable (MySQL en production, SQLite pour les tests).
 */

class PieceRepository
{
    public const PER_PAGE = 10;

    public function __construct(private PDO $db)
    {
    }

    // ------------------------------------------------------------------
    // Lecture
    // ------------------------------------------------------------------

    /**
     * @param array{q?:string,niveau?:string} $filters niveau : '' | 'alerte' (stock bas ou rupture) | 'rupture'
     * @return array{items: PieceModel[], total: int, page: int, pages: int}
     */
    public function search(array $filters, int $page = 1, int $perPage = self::PER_PAGE): array
    {
        [$where, $params] = $this->where($filters);

        $stmt = $this->db->prepare('SELECT COUNT(*) FROM pieces p' . $where);
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();

        $pages = max(1, (int) ceil($total / $perPage));
        $page  = min(max(1, $page), $pages);

        // Les pièces les plus urgentes (rupture, puis stock bas) en premier
        $stmt = $this->db->prepare(
            'SELECT p.* FROM pieces p' . $where .
            ' ORDER BY CASE WHEN p.quantite = 0 THEN 0 WHEN p.quantite <= p.seuil_alerte THEN 1 ELSE 2 END, p.nom, p.id
              LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue('limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue('offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => array_map([PieceModel::class, 'fromArray'], $stmt->fetchAll()),
            'total' => $total,
            'page'  => $page,
            'pages' => $pages,
        ];
    }

    public function find(int $id): ?PieceModel
    {
        $stmt = $this->db->prepare('SELECT * FROM pieces WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? PieceModel::fromArray($row) : null;
    }

    public function referenceExists(string $reference, ?int $exceptId = null): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM pieces WHERE reference = :reference AND id <> :except');
        $stmt->execute(['reference' => $reference, 'except' => $exceptId ?? 0]);
        return (bool) $stmt->fetchColumn();
    }

    /** Pièces disponibles (quantité > 0), pour la liste de consommation d'un entretien. */
    public function available(): array
    {
        return $this->db->query(
            'SELECT id, reference, nom, quantite FROM pieces WHERE quantite > 0 ORDER BY nom, reference'
        )->fetchAll();
    }

    /** Catalogue complet pour le choix du technicien (les pièces en rupture restent visibles, non sélectionnables). */
    public function catalog(): array
    {
        return $this->db->query(
            'SELECT id, reference, nom, emplacement, quantite, seuil_alerte, prix_unitaire FROM pieces ORDER BY nom, reference'
        )->fetchAll();
    }

    /**
     * Indicateurs en une seule requête.
     * @return array{total:int,rupture:int,alerte:int,valeur:float} alerte = stock bas (hors rupture)
     */
    public function stats(): array
    {
        $row = $this->db->query(
            'SELECT COUNT(*) AS total,
                    COALESCE(SUM(CASE WHEN quantite = 0 THEN 1 ELSE 0 END), 0) AS rupture,
                    COALESCE(SUM(CASE WHEN quantite > 0 AND quantite <= seuil_alerte THEN 1 ELSE 0 END), 0) AS alerte,
                    COALESCE(SUM(quantite * prix_unitaire), 0) AS valeur
             FROM pieces'
        )->fetch();
        return [
            'total'   => (int) $row['total'],
            'rupture' => (int) $row['rupture'],
            'alerte'  => (int) $row['alerte'],
            'valeur'  => (float) $row['valeur'],
        ];
    }

    /** Historique d'une pièce, du plus récent au plus ancien. */
    public function movements(int $pieceId, int $limit = 50): array
    {
        $stmt = $this->db->prepare(
            'SELECT m.*, u.prenom AS auteur_prenom, u.nom AS auteur_nom
             FROM mouvements_stock m
             LEFT JOIN users u ON u.id = m.auteur_id
             WHERE m.piece_id = :piece
             ORDER BY m.id DESC
             LIMIT :limit'
        );
        $stmt->bindValue('piece', $pieceId, PDO::PARAM_INT);
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Pièces consommées par une demande d'entretien, avec le coût de chaque ligne. */
    public function partsForEntretien(int $entretienId): array
    {
        $stmt = $this->db->prepare(
            "SELECT m.id, m.quantite, m.prix_unitaire, m.created_at, m.commentaire,
                    m.quantite * m.prix_unitaire AS cout,
                    p.id AS piece_id, p.reference, p.nom
             FROM mouvements_stock m
             JOIN pieces p ON p.id = m.piece_id
             WHERE m.entretien_id = :entretien AND m.type = 'sortie'
             ORDER BY m.id"
        );
        $stmt->execute(['entretien' => $entretienId]);
        return $stmt->fetchAll();
    }

    // ------------------------------------------------------------------
    // Écriture
    // ------------------------------------------------------------------

    /** Crée une pièce ; un stock de départ > 0 est enregistré comme première entrée. */
    public function create(array $data, ?int $authorId, ?DateTimeImmutable $now = null): int
    {
        $at = ($now ?? new DateTimeImmutable())->format('Y-m-d H:i:s');
        return $this->transaction(function () use ($data, $authorId, $at): int {
            $this->db->prepare(
                'INSERT INTO pieces (reference, nom, description, quantite, seuil_alerte, prix_unitaire, emplacement, created_at)
                 VALUES (:reference, :nom, :description, 0, :seuil, :prix, :emplacement, :created_at)'
            )->execute([
                'reference'   => $data['reference'],
                'nom'         => $data['nom'],
                'description' => $data['description'],
                'seuil'       => $data['seuil_alerte'],
                'prix'        => $data['prix_unitaire'],
                'emplacement' => $data['emplacement'],
                'created_at'  => $at,
            ]);
            $id = (int) $this->db->lastInsertId();
            if ((int) $data['quantite'] > 0) {
                $this->move($id, PieceModel::TYPE_IN, (int) $data['quantite'], $authorId, 'Stock initial', null, new DateTimeImmutable($at));
            }
            return $id;
        });
    }

    /** Modifie la fiche d'une pièce (jamais la quantité : voir move()). */
    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE pieces SET reference = :reference, nom = :nom, description = :description,
                    seuil_alerte = :seuil, prix_unitaire = :prix, emplacement = :emplacement
             WHERE id = :id'
        );
        $stmt->execute([
            'reference'   => $data['reference'],
            'nom'         => $data['nom'],
            'description' => $data['description'],
            'seuil'       => $data['seuil_alerte'],
            'prix'        => $data['prix_unitaire'],
            'emplacement' => $data['emplacement'],
            'id'          => $id,
        ]);
        // MySQL renvoie 0 ligne modifiée si rien n'a changé : on vérifie donc l'existence
        return $stmt->rowCount() === 1 || $this->find($id) !== null;
    }

    /** Supprime la pièce et son historique de mouvements (clé étrangère en cascade). */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM pieces WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() === 1;
    }

    /**
     * Enregistre une entrée ou une sortie de stock, de façon atomique.
     * @param int|null $entretienId demande d'entretien qui consomme la pièce (sorties)
     * @return int nouveau stock
     * @throws DomainException pièce introuvable ou stock insuffisant
     */
    public function move(
        int $pieceId,
        string $type,
        int $quantity,
        ?int $authorId,
        string $comment = '',
        ?int $entretienId = null,
        ?DateTimeImmutable $now = null
    ): int {
        if ($quantity < 1 || !isset(PieceModel::TYPE_LABELS[$type])) {
            throw new DomainException('Mouvement de stock invalide.');
        }
        $at = ($now ?? new DateTimeImmutable())->format('Y-m-d H:i:s');

        return $this->transaction(function () use ($pieceId, $type, $quantity, $authorId, $comment, $entretienId, $at): int {
            if ($type === PieceModel::TYPE_OUT) {
                // Condition dans le WHERE : jamais de stock négatif, même en cas d'accès simultanés
                $stmt = $this->db->prepare(
                    'UPDATE pieces SET quantite = quantite - :qty WHERE id = :id AND quantite >= :min'
                );
                $stmt->execute(['qty' => $quantity, 'id' => $pieceId, 'min' => $quantity]);
            } else {
                $stmt = $this->db->prepare('UPDATE pieces SET quantite = quantite + :qty WHERE id = :id');
                $stmt->execute(['qty' => $quantity, 'id' => $pieceId]);
            }

            if ($stmt->rowCount() !== 1) {
                $piece = $this->find($pieceId);
                throw new DomainException($piece === null
                    ? 'Cette pièce n’existe pas.'
                    : 'Stock insuffisant : il reste ' . $piece->getQuantite() . ' « ' . $piece->getNom() . ' ».');
            }

            $current = $this->find($pieceId);
            $this->db->prepare(
                'INSERT INTO mouvements_stock (piece_id, type, quantite, prix_unitaire, entretien_id, auteur_id, commentaire, created_at)
                 VALUES (:piece, :type, :qty, :prix, :entretien, :auteur, :commentaire, :created_at)'
            )->execute([
                'piece'       => $pieceId,
                'type'        => $type,
                'qty'         => $quantity,
                'prix'        => number_format($current->getPrixUnitaire(), 3, '.', ''),
                'entretien'   => $entretienId,
                'auteur'      => $authorId,
                'commentaire' => $comment,
                'created_at'  => $at,
            ]);
            return $current->getQuantite();
        });
    }

    /**
     * Sortie de plusieurs pièces pour une même intervention, tout ou rien :
     * si une seule ligne échoue (stock insuffisant, pièce inconnue), aucune sortie n'est enregistrée.
     * @param array<int,int> $lines id pièce => quantité
     * @return int nombre de lignes enregistrées
     * @throws DomainException
     */
    public function moveMany(array $lines, ?int $authorId, int $entretienId, string $comment = '', ?DateTimeImmutable $now = null): int
    {
        if (!$lines) {
            throw new DomainException('Aucune pièce sélectionnée.');
        }
        ksort($lines);   // ordre constant : évite les blocages entre deux techniciens qui valident en même temps
        return $this->transaction(function () use ($lines, $authorId, $entretienId, $comment, $now): int {
            foreach ($lines as $pieceId => $quantity) {
                $this->move((int) $pieceId, PieceModel::TYPE_OUT, (int) $quantity, $authorId, $comment, $entretienId, $now);
            }
            return count($lines);
        });
    }

    // ------------------------------------------------------------------
    // Interne
    // ------------------------------------------------------------------

    /** @return array{0:string,1:array<string,mixed>} */
    private function where(array $filters): array
    {
        $where = [];
        $params = [];

        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
            $where[] = "(p.reference LIKE :q1 ESCAPE '!' OR p.nom LIKE :q2 ESCAPE '!' OR p.emplacement LIKE :q3 ESCAPE '!')";
            $params += ['q1' => $like, 'q2' => $like, 'q3' => $like];
        }
        $level = $filters['niveau'] ?? '';
        if ($level === 'alerte') {
            $where[] = 'p.quantite <= p.seuil_alerte';
        } elseif ($level === 'rupture') {
            $where[] = 'p.quantite = 0';
        }
        return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $params];
    }

    private function transaction(callable $work): mixed
    {
        // move() peut être appelé dans la transaction de create() : on réutilise celle-ci
        if ($this->db->inTransaction()) {
            return $work();
        }
        $this->db->beginTransaction();
        try {
            $result = $work();
            $this->db->commit();
            return $result;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
