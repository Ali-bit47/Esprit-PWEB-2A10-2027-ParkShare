<?php

/**
 * app/Models/RecommandationModel.php
 * Représente UNE recommandation de service soumise par un utilisateur.
 * Attributs privés + getters/setters + fromArray() uniquement (aucune requête SQL).
 * Les champs « auteur* » / « relecteur* » / « serviceNom » sont optionnels :
 * ils proviennent des jointures pour l'affichage et ne sont pas stockés dans la table.
 */
class RecommandationModel
{
    public const STATUTS = ['en_attente', 'approuvee', 'rejetee'];

    private int $id = 0;
    private int $userId = 0;
    private string $titre = '';
    private string $description = '';
    private string $email = '';
    private string $statut = 'en_attente';
    private ?string $commentaireRelecteur = null;
    private ?int $relecteurId = null;
    private ?int $serviceId = null;
    private string $reviewedAt = '';
    private string $createdAt = '';
    private string $updatedAt = '';
    private int $emailNotifie = 0;
    private string $auteurNom = '';
    private string $auteurPrenom = '';
    private string $auteurEmail = '';
    private string $auteurRole = '';
    private string $relecteurNom = '';
    private string $serviceNom = '';

    public function __construct()
    {
    }

    public function getId(): int { return $this->id; }
    public function getUserId(): int { return $this->userId; }
    public function getTitre(): string { return $this->titre; }
    public function getDescription(): string { return $this->description; }
    public function getEmail(): string { return $this->email; }
    public function getEmailNotifie(): int { return $this->emailNotifie; }
    public function getStatut(): string { return $this->statut; }
    public function getCommentaireRelecteur(): ?string { return $this->commentaireRelecteur; }
    public function getRelecteurId(): ?int { return $this->relecteurId; }
    public function getServiceId(): ?int { return $this->serviceId; }
    public function getReviewedAt(): string { return $this->reviewedAt; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getUpdatedAt(): string { return $this->updatedAt; }
    public function getAuteurNom(): string { return $this->auteurNom; }
    public function getAuteurPrenom(): string { return $this->auteurPrenom; }
    public function getAuteurEmail(): string { return $this->auteurEmail; }
    public function getAuteurRole(): string { return $this->auteurRole; }
    public function getRelecteurNom(): string { return $this->relecteurNom; }
    public function getServiceNom(): string { return $this->serviceNom; }

    public function setId(int $id): void { $this->id = $id; }
    public function setUserId(int $id): void { $this->userId = $id; }
    public function setTitre(string $titre): void { $this->titre = $titre; }
    public function setDescription(string $description): void { $this->description = $description; }
    public function setEmail(string $email): void { $this->email = $email; }
    public function setEmailNotifie(int $n): void { $this->emailNotifie = $n; }
    public function setStatut(string $statut): void { $this->statut = $statut; }
    public function setCommentaireRelecteur(?string $c): void { $this->commentaireRelecteur = $c; }
    public function setRelecteurId(?int $id): void { $this->relecteurId = $id; }
    public function setServiceId(?int $id): void { $this->serviceId = $id; }
    public function setReviewedAt(string $d): void { $this->reviewedAt = $d; }
    public function setCreatedAt(string $d): void { $this->createdAt = $d; }
    public function setUpdatedAt(string $d): void { $this->updatedAt = $d; }
    public function setAuteurNom(string $nom): void { $this->auteurNom = $nom; }
    public function setAuteurPrenom(string $prenom): void { $this->auteurPrenom = $prenom; }
    public function setAuteurEmail(string $email): void { $this->auteurEmail = $email; }
    public function setAuteurRole(string $role): void { $this->auteurRole = $role; }
    public function setRelecteurNom(string $nom): void { $this->relecteurNom = $nom; }
    public function setServiceNom(string $nom): void { $this->serviceNom = $nom; }

    public static function statutLabel(string $statut): string
    {
        return [
            'en_attente' => 'En attente',
            'approuvee'  => 'Approuvée',
            'rejetee'    => 'Rejetée',
        ][$statut] ?? $statut;
    }

    public static function fromArray(array $row): self
    {
        $reco = new self();
        $reco->setId((int) ($row['id'] ?? 0));
        $reco->setUserId((int) ($row['user_id'] ?? 0));
        $reco->setTitre((string) ($row['titre'] ?? ''));
        $reco->setDescription((string) ($row['description'] ?? ''));
        $reco->setEmail((string) ($row['email'] ?? ''));
        $reco->setEmailNotifie((int) ($row['email_notifie'] ?? 0));
        $reco->setStatut((string) ($row['statut'] ?? 'en_attente'));
        $reco->setCommentaireRelecteur($row['commentaire_relecteur'] ?? null);
        $reco->setRelecteurId(isset($row['relecteur_id']) ? (int) $row['relecteur_id'] : null);
        $reco->setServiceId(isset($row['service_id']) ? (int) $row['service_id'] : null);
        $reco->setReviewedAt((string) ($row['reviewed_at'] ?? ''));
        $reco->setCreatedAt((string) ($row['created_at'] ?? ''));
        $reco->setUpdatedAt((string) ($row['updated_at'] ?? ''));
        $reco->setAuteurNom((string) ($row['auteur_nom'] ?? ''));
        $reco->setAuteurPrenom((string) ($row['auteur_prenom'] ?? ''));
        $reco->setAuteurEmail((string) ($row['auteur_email'] ?? ''));
        $reco->setAuteurRole((string) ($row['auteur_role'] ?? ''));
        $reco->setRelecteurNom((string) ($row['relecteur_nom'] ?? ''));
        $reco->setServiceNom((string) ($row['service_nom'] ?? ''));
        return $reco;
    }
}