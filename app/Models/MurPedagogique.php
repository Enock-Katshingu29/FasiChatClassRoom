<?php

declare(strict_types=1);

namespace App\Models;

use App\Repositories\MessageRepository;
use App\Services\PolitiqueMessagerie;

final class MurPedagogique
{
    public function __construct(
        private int $coursId,
        private MessageRepository $messages,
        private PolitiqueMessagerie $politique
    ) {
    }

    public function publier(
        Utilisateur $auteur,
        string $contenu,
        ?int $fichierId = null
    ): int {
        $this->politique->autoriserPublicationCours($auteur, $this->coursId);
        $message = new MessagePublic(
            null,
            (int) $auteur->getId(),
            $contenu,
            $this->coursId,
            $this->politique->promotionIdPourCours($this->coursId),
            $fichierId
        );

        return $this->messages->enregistrer($message);
    }

    public function consulter(Utilisateur $utilisateur): array
    {
        $this->politique->autoriserPublicationCours($utilisateur, $this->coursId);

        return $this->messages->listerPourCours($this->coursId);
    }
}
