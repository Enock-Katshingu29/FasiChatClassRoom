<?php

declare(strict_types=1);

namespace App\Models;

class MessagePublic extends Message
{
    public function __construct(
        ?int $id,
        int $auteurId,
        string $contenu,
        protected ?int $coursId = null,
        protected ?int $promotionId = null,
        ?int $fichierId = null
    ) {
        parent::__construct($id, $auteurId, $contenu, $fichierId);
    }

    public function getType(): string
    {
        return 'PUBLIC';
    }

    public function getCoursId(): ?int
    {
        return $this->coursId;
    }

    public function getPromotionId(): ?int
    {
        return $this->promotionId;
    }

    public function estVisiblePar(Utilisateur $utilisateur): bool
    {
        if ($this->promotionId === null) {
            return true;
        }

        return !($utilisateur instanceof Etudiant)
            || $utilisateur->getPromotionId() === $this->promotionId;
    }
}
