<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;
use InvalidArgumentException;

abstract class Fichier
{
    public function __construct(
        protected ?int $id,
        protected int $proprietaireId,
        protected string $nomOriginal,
        protected string $chemin,
        protected string $typeMime,
        protected int $taille,
        protected ?DateTimeImmutable $dateCreation = null
    ) {
        if ($taille <= 0 || $taille > 20 * 1024 * 1024) {
            throw new InvalidArgumentException('Le fichier doit peser entre 1 octet et 20 Mo.');
        }

        if (!$this->accepteTypeMime($typeMime)) {
            throw new InvalidArgumentException("Type de fichier non autorisé: {$typeMime}");
        }

        $this->dateCreation ??= new DateTimeImmutable();
    }

    abstract public function getCategorie(): string;

    abstract protected function accepteTypeMime(string $typeMime): bool;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProprietaireId(): int
    {
        return $this->proprietaireId;
    }

    public function getNomOriginal(): string
    {
        return $this->nomOriginal;
    }

    public function getChemin(): string
    {
        return $this->chemin;
    }

    public function getTypeMime(): string
    {
        return $this->typeMime;
    }

    public function getTaille(): int
    {
        return $this->taille;
    }

    public static function creer(
        ?int $id,
        int $proprietaireId,
        string $nomOriginal,
        string $chemin,
        string $typeMime,
        int $taille
    ): self {
        if (str_starts_with($typeMime, 'image/')) {
            return new Image($id, $proprietaireId, $nomOriginal, $chemin, $typeMime, $taille);
        }

        if (str_starts_with($typeMime, 'video/')) {
            return new Video($id, $proprietaireId, $nomOriginal, $chemin, $typeMime, $taille);
        }

        if (str_starts_with($typeMime, 'audio/')) {
            return new Audio($id, $proprietaireId, $nomOriginal, $chemin, $typeMime, $taille);
        }

        return new Document($id, $proprietaireId, $nomOriginal, $chemin, $typeMime, $taille);
    }
}
