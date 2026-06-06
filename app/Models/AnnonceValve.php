<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;
use InvalidArgumentException;

final class AnnonceValve extends MessagePublic
{
    public function __construct(
        ?int $id,
        int $auteurId,
        private string $titre,
        string $contenu,
        private string $categorie,
        private ?DateTimeImmutable $dateExpiration = null,
        private bool $active = true,
        ?int $fichierId = null
    ) {
        parent::__construct($id, $auteurId, $contenu, null, null, $fichierId);
        $this->titre = trim($titre);
        $this->categorie = strtoupper(trim($categorie));

        if ($this->titre === '') {
            throw new InvalidArgumentException('Le titre de l’annonce est obligatoire.');
        }
    }

    public function getType(): string
    {
        return 'ANNONCE_VALVE';
    }

    public function getTitre(): string
    {
        return $this->titre;
    }

    public function getCategorie(): string
    {
        return $this->categorie;
    }

    public function getDateExpiration(): ?DateTimeImmutable
    {
        return $this->dateExpiration;
    }

    public function estActive(): bool
    {
        return $this->active
            && ($this->dateExpiration === null || $this->dateExpiration >= new DateTimeImmutable('today'));
    }

    public function archiver(): void
    {
        $this->active = false;
    }
}
