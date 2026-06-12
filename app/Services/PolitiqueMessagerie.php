<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Role;
use App\Models\Utilisateur;
use App\Repositories\CoursRepository;
use DomainException;

final class PolitiqueMessagerie
{
    public function __construct(private CoursRepository $cours)
    {
    }

    public function autoriserMessagePrive(
        Utilisateur $auteur,
        Utilisateur $destinataire
    ): void {
        if ($auteur->getId() === $destinataire->getId()) {
            throw new DomainException('Un message privé doit avoir un autre destinataire.');
        }

        $autorise = match ($auteur->getRole()) {
            Role::ETUDIANT => $auteur instanceof \App\Models\Etudiant
                && $destinataire instanceof \App\Models\Etudiant
                && $auteur->getPromotionId() !== null
                && $auteur->getPromotionId() === $destinataire->getPromotionId(),
            Role::ENSEIGNANT => $destinataire->getRole() === Role::ENSEIGNANT
                || (
                    $destinataire->getRole() === Role::ASSISTANT
                    && $this->cours->intervenantsPartagentCours(
                        (int) $auteur->getId(),
                        (int) $destinataire->getId()
                    )
                ),
            Role::ASSISTANT => $destinataire->getRole() === Role::ENSEIGNANT
                && $this->cours->intervenantsPartagentCours(
                    (int) $auteur->getId(),
                    (int) $destinataire->getId()
                ),
            Role::DOYEN => $destinataire->getRole() === Role::VICE_DOYEN,
            Role::VICE_DOYEN => $destinataire->getRole() === Role::DOYEN,
            default => false,
        };

        if (!$autorise) {
            throw new DomainException('Cette conversation privée n’est pas autorisée pour ces rôles.');
        }
    }

    public function autoriserPublicationCours(Utilisateur $auteur, int $coursId): void
    {
        if (!$this->cours->existe($coursId)) {
            throw new DomainException('Le cours demandé est introuvable.');
        }

        $autorise = match ($auteur->getRole()) {
            Role::ETUDIANT => $this->cours->etudiantAppartientAuCours(
                (int) $auteur->getId(),
                $coursId
            ),
            Role::ENSEIGNANT, Role::ASSISTANT => $this->cours->utilisateurEstIntervenant(
                (int) $auteur->getId(),
                $coursId
            ),
            default => false,
        };

        if (!$autorise) {
            throw new DomainException('Vous ne pouvez pas publier sur le mur de ce cours.');
        }
    }

    public function promotionIdPourCours(int $coursId): int
    {
        $promotionId = $this->cours->promotionIdPourCours($coursId);

        if ($promotionId === null) {
            throw new DomainException('Le cours demandé est introuvable.');
        }

        return $promotionId;
    }
}
