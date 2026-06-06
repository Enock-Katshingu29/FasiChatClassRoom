<?php

declare(strict_types=1);

namespace App\Models;

use InvalidArgumentException;

final class Cours
{
    /** @param int[] $enseignantIds */
    public function __construct(
        private ?int $id,
        private string $code,
        private string $intitule,
        private int $promotionId,
        private array $enseignantIds = []
    ) {
        $this->code = strtoupper(trim($code));
        $this->intitule = trim($intitule);

        if ($this->code === '' || $this->intitule === '') {
            throw new InvalidArgumentException('Le code et l’intitulé du cours sont obligatoires.');
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getIntitule(): string
    {
        return $this->intitule;
    }

    public function getPromotionId(): int
    {
        return $this->promotionId;
    }

    public function assignerEnseignant(int $enseignantId): void
    {
        if (!in_array($enseignantId, $this->enseignantIds, true)) {
            $this->enseignantIds[] = $enseignantId;
        }
    }

    public function getEnseignantIds(): array
    {
        return $this->enseignantIds;
    }
}
