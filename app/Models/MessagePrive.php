<?php

declare(strict_types=1);

namespace App\Models;

final class MessagePrive extends Message
{
    public function __construct(
        ?int $id,
        int $auteurId,
        string $contenu,
        private int $destinataireId,
        ?int $fichierId = null
    ) {
        parent::__construct($id, $auteurId, $contenu, $fichierId);
    }

    public function getType(): string
    {
        return 'PRIVE';
    }

    public function getDestinataireId(): int
    {
        return $this->destinataireId;
    }

    public function estVisiblePar(Utilisateur $utilisateur): bool
    {
        return in_array(
            $utilisateur->getId(),
            [$this->auteurId, $this->destinataireId],
            true
        );
    }
}
