<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Role;

final class Etudiant extends Utilisateur
{
    public function __construct(
        ?int $id,
        string $matricule,
        string $nom,
        string $prenom,
        string $email,
        string $motDePasseHash,
        private ?int $promotionId = null,
        bool $actif = true
    ) {
        parent::__construct($id, $matricule, $nom, $prenom, $email, $motDePasseHash, $actif);
    }

    public function getRole(): string
    {
        return Role::ETUDIANT;
    }

    public function getRouteTableauDeBord(): string
    {
        return '/index.php?route=dashboard';
    }

    public function getPromotionId(): ?int
    {
        return $this->promotionId;
    }

    public function rejoindrePromotion(int $promotionId): void
    {
        $this->promotionId = $promotionId;
    }

    public function permissions(): array
    {
        return array_merge(parent::permissions(), [
            'consulter_cours',
            'telecharger_fichier',
            'participer_cours',
            'envoyer_message_prive_etudiant',
            'publier_message_cours',
            'envoyer_message_vocal',
        ]);
    }
}
