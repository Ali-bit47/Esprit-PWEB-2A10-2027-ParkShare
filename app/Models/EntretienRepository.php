<?php
/**
 * app/Models/EntretienRepository.php
 * Accès à la base pour le module Entretien du matériel.
 *
 * Choix d'optimisation :
 *  - une seule requête avec jointures pour chaque liste (pas de requête par ligne) ;
 *  - indicateurs du tableau de bord calculés en UNE requête (SUM(CASE ...)) ;
 *  - changement de statut atomique : UPDATE ... WHERE statut = ancien statut
 *    (deux techniciens ne peuvent pas traiter la même demande en même temps),
 *    historique (et matériel choisi, à la confirmation) écrits dans la même transaction ;
 *  - SQL portable (MySQL en production, SQLite pour les tests automatisés).
 */

class EntretienRepository
{
    public const PER_PAGE = 10;

    private const SELECT = 'SELECT e.*,
            q.nom AS equipement_nom,
            d.prenom AS demandeur_prenom, d.nom AS demandeur_nom,
            t.prenom AS technicien_prenom, t.nom AS technicien_nom
        FROM entretiens e
        JOIN equipements q ON q.id = e.equipement_id
        LEFT JOIN users d ON d.id = e.demandeur_id
        LEFT JOIN users t ON t.id = e.technicien_id';

    /** Demandes ouvertes d'abord, puis par priorité décroissante, puis les plus anciennes. */
    private const ORDER = " ORDER BY CASE WHEN e.statut IN ('traite', 'annule') THEN 1 ELSE 0 END,
            CASE e.priorite WHEN 'urgente' THEN 0 WHEN 'haute' THEN 1 WHEN 'normale' THEN 2 ELSE 3 END,
            e.created_at ASC, e.id ASC";

    public function __construct(private PDO $db)
    {
    }

    // ------------------------------------------------------------------
    // Lecture
    // ------------------------------------------------------------------

    /**
     * Liste filtrée et paginée.
     * @param array{q?:string,statut?:string,priorite?:string,technicien_id?:int} $filters
     * @return array{items: EntretienModel[], total: int, page: int, pages: int}
     */
    public function search(array $filters, int $page = 1, int $perPage = self::PER_PAGE): array
    {
        [$where, $params] = $this->where($filters);

        $stmt = $this->db->prepare('SELECT COUNT(*) FROM entretiens e JOIN equipements q ON q.id = e.equipement_id' . $where);
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();

        $pages = max(1, (int) ceil($total / $perPage));
        $page  = min(max(1, $page), $pages);

        $stmt = $this->db->prepare(self::SELECT . $where . self::ORDER . ' LIMIT :limit OFFSET :offset');
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue('limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue('offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => array_map([EntretienModel::class, 'fromArray'], $stmt->fetchAll()),
            'total' => $total,
            'page'  => $page,
            'pages' => $pages,
        ];
    }

    public function find(int $id): ?EntretienModel
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE e.id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? EntretienModel::fromArray($row) : null;
    }

    /** Signalements d'un utilisateur (Front Office). */
    public function byRequester(int $userId): array
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE e.demandeur_id = :user' . self::ORDER);
        $stmt->execute(['user' => $userId]);
        return array_map([EntretienModel::class, 'fromArray'], $stmt->fetchAll());
    }

    /** Demandes ouvertes assignées à un technicien (espace technicien). */
    public function openAssignedTo(int $technicianId): array
    {
        $stmt = $this->db->prepare(
            self::SELECT . " WHERE e.technicien_id = :tech AND e.statut IN ('en_attente', 'en_cours')" . self::ORDER
        );
        $stmt->execute(['tech' => $technicianId]);
        return array_map([EntretienModel::class, 'fromArray'], $stmt->fetchAll());
    }

    /** Demandes ouvertes sans technicien : le technicien peut en prendre une en la démarrant. */
    public function openUnassigned(): array
    {
        $stmt = $this->db->query(
            self::SELECT . " WHERE e.technicien_id IS NULL AND e.statut IN ('en_attente', 'en_cours')" . self::ORDER
        );
        return array_map([EntretienModel::class, 'fromArray'], $stmt->fetchAll());
    }

    /** Dernières demandes ouvertes (tableau de bord). */
    public function latestOpen(int $limit = 3): array
    {
        $stmt = $this->db->prepare(self::SELECT . " WHERE e.statut IN ('en_attente', 'en_cours')" . self::ORDER . ' LIMIT :limit');
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return array_map([EntretienModel::class, 'fromArray'], $stmt->fetchAll());
    }

    /**
     * Vue « état » : une seule requête, regroupée en PHP.
     * Toujours en panne (en attente) et en cours de réparation : toutes les demandes ouvertes ;
     * réparé : les interventions terminées avec succès dans les 30 derniers jours.
     * @return array{en_attente: EntretienModel[], en_cours: EntretienModel[], traite: EntretienModel[]}
     */
    public function board(?DateTimeImmutable $now = null): array
    {
        $since = ($now ?? new DateTimeImmutable())->modify('-30 days')->format('Y-m-d H:i:s');
        $stmt = $this->db->prepare(
            self::SELECT . " WHERE e.statut IN ('en_attente', 'en_cours')
                OR (e.statut = 'traite' AND e.resultat = 'repare' AND e.date_cloture >= :since)"
            . ' ORDER BY e.lieu, q.nom, e.id'
        );
        $stmt->execute(['since' => $since]);

        $board = ['en_attente' => [], 'en_cours' => [], 'traite' => []];
        foreach ($stmt->fetchAll() as $row) {
            $board[$row['statut']][] = EntretienModel::fromArray($row);
        }
        return $board;
    }

    /** Historique d'une demande, du plus ancien au plus récent. */
    public function history(int $id): array
    {
        $stmt = $this->db->prepare(
            'SELECT h.*, u.prenom AS auteur_prenom, u.nom AS auteur_nom
             FROM entretien_historique h
             LEFT JOIN users u ON u.id = h.auteur_id
             WHERE h.entretien_id = :id
             ORDER BY h.id ASC'
        );
        $stmt->execute(['id' => $id]);
        return $stmt->fetchAll();
    }

    /**
     * Indicateurs du tableau de bord en une seule requête.
     * @return array{total:int,en_attente:int,en_cours:int,traites_30j:int,urgents:int}
     */
    public function stats(?DateTimeImmutable $now = null): array
    {
        $since = ($now ?? new DateTimeImmutable())->modify('-30 days')->format('Y-m-d H:i:s');
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(CASE WHEN statut = 'en_attente' THEN 1 ELSE 0 END), 0) AS en_attente,
                    COALESCE(SUM(CASE WHEN statut = 'en_cours' THEN 1 ELSE 0 END), 0) AS en_cours,
                    COALESCE(SUM(CASE WHEN statut = 'traite' AND date_cloture >= :since THEN 1 ELSE 0 END), 0) AS traites_30j,
                    COALESCE(SUM(CASE WHEN statut IN ('en_attente', 'en_cours') AND priorite = 'urgente' THEN 1 ELSE 0 END), 0) AS urgents
             FROM entretiens"
        );
        $stmt->execute(['since' => $since]);
        return array_map('intval', $stmt->fetch());
    }

    /** Techniciens actifs (liste d'assignation). */
    public function technicians(): array
    {
        return $this->db->query(
            "SELECT id, prenom, nom FROM users WHERE role = 'technicien' AND statut = 'actif' ORDER BY prenom, nom"
        )->fetchAll();
    }

    /** Éléments du parking qu'on peut signaler (barrière, caméra, route…) : liste des formulaires. */
    public function equipements(): array
    {
        return $this->db->query('SELECT id, nom FROM equipements ORDER BY CASE WHEN nom = \'Autre\' THEN 1 ELSE 0 END, nom')->fetchAll();
    }

    public function equipementExists(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM equipements WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return (bool) $stmt->fetchColumn();
    }

    public function isActiveTechnician(int $id): bool
    {
        $stmt = $this->db->prepare("SELECT 1 FROM users WHERE id = :id AND role = 'technicien' AND statut = 'actif'");
        $stmt->execute(['id' => $id]);
        return (bool) $stmt->fetchColumn();
    }

    // ------------------------------------------------------------------
    // Écriture
    // ------------------------------------------------------------------

    /** Crée une demande « en attente » et sa première ligne d'historique. */
    public function create(array $data, ?int $requesterId, ?DateTimeImmutable $now = null): int
    {
        $at = ($now ?? new DateTimeImmutable())->format('Y-m-d H:i:s');
        return $this->transaction(function () use ($data, $requesterId, $at): int {
            $this->db->prepare(
                'INSERT INTO entretiens (equipement_id, demandeur_id, lieu, titre, description, priorite, created_at)
                 VALUES (:equipement_id, :demandeur_id, :lieu, :titre, :description, :priorite, :created_at)'
            )->execute([
                'equipement_id' => $data['equipement_id'],
                'demandeur_id' => $requesterId,
                'lieu'         => $data['lieu'],
                'titre'        => $data['titre'],
                'description'  => $data['description'],
                'priorite'     => $data['priorite'],
                'created_at'   => $at,
            ]);
            $id = (int) $this->db->lastInsertId();
            $this->log($id, $requesterId, null, EntretienModel::STATUS_PENDING, 'Demande créée.', $at);
            return $id;
        });
    }

    /** Modifie une demande encore ouverte. @return bool false si elle est introuvable ou clôturée */
    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE entretiens
             SET equipement_id = :equipement_id, lieu = :lieu, titre = :titre, description = :description, priorite = :priorite
             WHERE id = :id AND statut IN ('en_attente', 'en_cours')"
        );
        $stmt->execute([
            'equipement_id' => $data['equipement_id'],
            'lieu'        => $data['lieu'],
            'titre'       => $data['titre'],
            'description' => $data['description'],
            'priorite'    => $data['priorite'],
            'id'          => $id,
        ]);
        return $stmt->rowCount() === 1;
    }

    /** Assigne (ou réassigne) un technicien à une demande ouverte. */
    public function assign(int $id, int $technicianId): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE entretiens SET technicien_id = :tech
             WHERE id = :id AND statut IN ('en_attente', 'en_cours')"
        );
        $stmt->execute(['tech' => $technicianId, 'id' => $id]);
        return $stmt->rowCount() === 1;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM entretiens WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() === 1;
    }

    /**
     * Change le statut d'une demande de façon atomique (statut + historique dans la même transaction).
     *
     * @param array{statut:string,technicien_id:?int,resultat:string,commentaire:string} $data (déjà validé)
     * @throws DomainException si la transition est interdite ou si la demande a été modifiée entre-temps
     */
    public function transition(EntretienModel $entretien, array $data, ?int $authorId, ?DateTimeImmutable $now = null): void
    {
        $at = ($now ?? new DateTimeImmutable())->format('Y-m-d H:i:s');
        $this->transaction(fn() => $this->applyTransition($entretien, $data, $authorId, $at));
    }

    /**
     * Confirmation par le technicien : la demande passe « en cours », elle lui est assignée
     * et le matériel qu'il a choisi est enregistré, le tout en une seule transaction.
     *
     * @param int[] $materialIds matériel (outillage) choisi, peut être vide
     * @throws DomainException si la demande n'est plus « en attente » ou a été prise entre-temps
     */
    public function confirm(EntretienModel $entretien, int $technicianId, array $materialIds, ?int $authorId, ?DateTimeImmutable $now = null): void
    {
        $at = ($now ?? new DateTimeImmutable())->format('Y-m-d H:i:s');
        $this->transaction(function () use ($entretien, $technicianId, $materialIds, $authorId, $at): void {
            $this->applyTransition($entretien, [
                'statut'        => EntretienModel::STATUS_PROGRESS,
                'technicien_id' => $technicianId,
                'resultat'      => '',
                'commentaire'   => 'Demande confirmée, intervention prise en charge.',
            ], $authorId, $at);
            $this->replaceMaterials($entretien->getId(), $materialIds);
        });
    }

    // ------------------------------------------------------------------
    // Matériel (outillage) choisi pour l'intervention
    // ------------------------------------------------------------------

    /** Matériel que le technicien peut choisir (hors matériel hors service). */
    public function workMaterials(): array
    {
        return $this->db->query(
            "SELECT id, reference, nom FROM materiel WHERE etat <> 'hors_service' ORDER BY nom, reference"
        )->fetchAll();
    }

    /** Matériel choisi pour une demande. */
    public function materialsOf(int $entretienId): array
    {
        $stmt = $this->db->prepare(
            'SELECT m.id, m.reference, m.nom
             FROM entretien_materiel em JOIN materiel m ON m.id = em.materiel_id
             WHERE em.entretien_id = :id ORDER BY m.nom, m.reference'
        );
        $stmt->execute(['id' => $entretienId]);
        return $stmt->fetchAll();
    }

    // ------------------------------------------------------------------
    // Travaux effectués (CRUD du technicien dans « Mes interventions »)
    // ------------------------------------------------------------------

    /** @return array<int,array<string,mixed>> travaux d'une demande, du plus ancien au plus récent */
    public function works(int $entretienId): array
    {
        $stmt = $this->db->prepare(
            'SELECT w.*, u.prenom AS technicien_prenom, u.nom AS technicien_nom
             FROM entretien_travaux w LEFT JOIN users u ON u.id = w.technicien_id
             WHERE w.entretien_id = :id ORDER BY w.id ASC'
        );
        $stmt->execute(['id' => $entretienId]);
        return $stmt->fetchAll();
    }

    /** @return array<string,mixed>|null */
    public function findWork(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM entretien_travaux WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function countWorks(int $entretienId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM entretien_travaux WHERE entretien_id = :id');
        $stmt->execute(['id' => $entretienId]);
        return (int) $stmt->fetchColumn();
    }

    public function addWork(int $entretienId, ?int $technicianId, string $description, ?DateTimeImmutable $now = null): int
    {
        $this->db->prepare(
            'INSERT INTO entretien_travaux (entretien_id, technicien_id, description, created_at)
             VALUES (:entretien, :tech, :description, :created_at)'
        )->execute([
            'entretien'   => $entretienId,
            'tech'        => $technicianId,
            'description' => $description,
            'created_at'  => ($now ?? new DateTimeImmutable())->format('Y-m-d H:i:s'),
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function updateWork(int $id, string $description): bool
    {
        $stmt = $this->db->prepare('UPDATE entretien_travaux SET description = :description WHERE id = :id');
        $stmt->execute(['description' => $description, 'id' => $id]);
        return $stmt->rowCount() === 1;
    }

    public function deleteWork(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM entretien_travaux WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() === 1;
    }

    /** Nouveaux signalements : en attente et sans technicien (badge du menu, liste des demandes à confirmer). */
    public function countAwaiting(): int
    {
        return (int) $this->db->query(
            "SELECT COUNT(*) FROM entretiens WHERE statut = 'en_attente' AND technicien_id IS NULL"
        )->fetchColumn();
    }

    // ------------------------------------------------------------------
    // Interne
    // ------------------------------------------------------------------

    /** Écrit le changement de statut + l'historique. À appeler dans une transaction. */
    private function applyTransition(EntretienModel $entretien, array $data, ?int $authorId, string $at): void
    {
        $from = $entretien->getStatut();
        $to   = $data['statut'];
        if (!EntretienModel::canTransition($from, $to)) {
            throw new DomainException('Transition de statut interdite : ' . $from . ' → ' . $to);
        }

        $stmt = $this->db->prepare(
            'UPDATE entretiens
             SET statut = :to,
                 technicien_id = COALESCE(:tech, technicien_id),
                 resultat = :resultat,
                 date_debut = COALESCE(:debut, date_debut),
                 date_cloture = COALESCE(:cloture, date_cloture)
             WHERE id = :id AND statut = :from'
        );
        $stmt->execute([
            'to'       => $to,
            'tech'     => $data['technicien_id'] ?: null,
            'resultat' => $data['resultat'] !== '' ? $data['resultat'] : null,
            'debut'    => $to === EntretienModel::STATUS_PROGRESS ? $at : null,
            'cloture'  => EntretienModel::isFinal($to) ? $at : null,
            'id'       => $entretien->getId(),
            'from'     => $from,
        ]);
        if ($stmt->rowCount() !== 1) {
            throw new DomainException('Cette demande a été modifiée par quelqu’un d’autre. Rechargez la page.');
        }
        $this->log($entretien->getId(), $authorId, $from, $to, $data['commentaire'], $at);
    }

    /** Remplace le matériel choisi pour une demande (les identifiants inconnus sont ignorés). */
    private function replaceMaterials(int $entretienId, array $materialIds): void
    {
        $this->db->prepare('DELETE FROM entretien_materiel WHERE entretien_id = :id')->execute(['id' => $entretienId]);
        $insert = $this->db->prepare(
            'INSERT INTO entretien_materiel (entretien_id, materiel_id)
             SELECT :entretien, id FROM materiel WHERE id = :materiel'
        );
        foreach (array_unique(array_filter(array_map('intval', $materialIds), fn(int $id) => $id > 0)) as $materialId) {
            $insert->execute(['entretien' => $entretienId, 'materiel' => $materialId]);
        }
    }

    private function log(int $entretienId, ?int $authorId, ?string $from, string $to, string $comment, string $at): void
    {
        $this->db->prepare(
            'INSERT INTO entretien_historique (entretien_id, auteur_id, ancien_statut, nouveau_statut, commentaire, created_at)
             VALUES (:entretien, :auteur, :ancien, :nouveau, :commentaire, :created_at)'
        )->execute([
            'entretien'   => $entretienId,
            'auteur'      => $authorId,
            'ancien'      => $from,
            'nouveau'     => $to,
            'commentaire' => $comment,
            'created_at'  => $at,
        ]);
    }

    /** @return array{0:string,1:array<string,mixed>} clause WHERE et paramètres nommés */
    private function where(array $filters): array
    {
        $where = [];
        $params = [];

        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            // '!' sert de caractère d'échappement : identique en MySQL et en SQLite
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
            $where[] = "(e.titre LIKE :q1 ESCAPE '!' OR q.nom LIKE :q2 ESCAPE '!' OR e.lieu LIKE :q3 ESCAPE '!')";
            $params += ['q1' => $like, 'q2' => $like, 'q3' => $like];
        }
        if (isset(EntretienModel::STATUS_LABELS[$filters['statut'] ?? ''])) {
            $where[] = 'e.statut = :statut';
            $params['statut'] = $filters['statut'];
        }
        if (isset(EntretienModel::PRIORITY_LABELS[$filters['priorite'] ?? ''])) {
            $where[] = 'e.priorite = :priorite';
            $params['priorite'] = $filters['priorite'];
        }
        if ((int) ($filters['technicien_id'] ?? 0) > 0) {
            $where[] = 'e.technicien_id = :technicien';
            $params['technicien'] = (int) $filters['technicien_id'];
        }
        return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $params];
    }

    /** Exécute $work dans une transaction (annulée si une exception est levée). */
    private function transaction(callable $work): mixed
    {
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
