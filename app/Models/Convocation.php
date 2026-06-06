<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;
use InvalidArgumentException;

final class Convocation extends MessagePublic
{
    public function __construct(
        ?int $id,
        int $auteurId,
        string $objet,
        string $contenu,
        private DateTimeImmutable $dateReunion,
        private string $lieu,
        private array $rolesDestinataires,
        private string $statut = 'ENVOYEE'
    ) {
        parent::__construct(
            $id,
            $auteurId,
            trim($contenu) !== '' ? $contenu : 'Convocation officielle.'
        );
        $this->objet = trim($objet);
        $this->lieu = trim($lieu);

        if ($this->objet === '' || $this->lieu === '') {
            throw new InvalidArgumentException('L’objet et le lieu sont obligatoires.');
        }
    }

    private string $objet;

    public function getType(): string
    {
        return 'CONVOCATION';
    }

    public function getObjet(): string
    {
        return $this->objet;
    }

    public function getDateReunion(): DateTimeImmutable
    {
        return $this->dateReunion;
    }

    public function getLieu(): string
    {
        return $this->lieu;
    }

    public function getRolesDestinataires(): array
    {
        return $this->rolesDestinataires;
    }

    public function getStatut(): string
    {
        return $this->statut;
    }

    public function estVisiblePar(Utilisateur $utilisateur): bool
    {
        return $utilisateur->getId() === $this->auteurId
            || in_array($utilisateur->getRole(), $this->rolesDestinataires, true);
    }
}
