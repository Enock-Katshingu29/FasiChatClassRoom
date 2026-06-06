<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;
use InvalidArgumentException;

abstract class Message
{
    public function __construct(
        protected ?int $id,
        protected int $auteurId,
        protected string $contenu,
        protected ?int $fichierId = null,
        protected ?DateTimeImmutable $dateCreation = null
    ) {
        $this->setContenu($contenu);
        $this->dateCreation ??= new DateTimeImmutable();
    }

    abstract public function getType(): string;

    abstract public function estVisiblePar(Utilisateur $utilisateur): bool;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAuteurId(): int
    {
        return $this->auteurId;
    }

    public function getContenu(): string
    {
        return $this->contenu;
    }

    public function setContenu(string $contenu): void
    {
        $contenu = trim($contenu);

        if ($contenu === '' && $this->fichierId === null) {
            throw new InvalidArgumentException('Le message doit contenir du texte ou un fichier.');
        }

        $this->contenu = $contenu;
    }

    public function getFichierId(): ?int
    {
        return $this->fichierId;
    }

    public function getDateCreation(): DateTimeImmutable
    {
        return $this->dateCreation;
    }
}
