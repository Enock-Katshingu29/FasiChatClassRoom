<?php

declare(strict_types=1);

namespace App\Models;

use InvalidArgumentException;

final class Promotion
{
    public function __construct(
        private ?int $id,
        private string $nom,
        private string $niveau = '',
        private string $anneeAcademique = ''
    ) {
        $this->nom = trim($nom);
        $this->niveau = strtoupper(trim($niveau));

        if ($this->nom === '') {
            throw new InvalidArgumentException('Le nom de la promotion est obligatoire.');
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function getNiveau(): string
    {
        return $this->niveau;
    }

    public function getAnneeAcademique(): string
    {
        return $this->anneeAcademique;
    }
}
