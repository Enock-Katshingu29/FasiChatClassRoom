<?php

declare(strict_types=1);

namespace App\Models;

use App\Contracts\ConvoqueReunionInterface;
use App\Core\Role;
use DateTimeImmutable;
use LogicException;

abstract class AutoriteAcademique extends Utilisateur implements ConvoqueReunionInterface
{
    public function getRouteTableauDeBord(): string
    {
        return '/index.php?route=dashboard';
    }

    public function peutConvoquer(): bool
    {
        return true;
    }

    public function rolesConvoquables(): array
    {
        return [Role::ENSEIGNANT, Role::ASSISTANT];
    }

    public function convoquer(
        string $objet,
        DateTimeImmutable $dateReunion,
        string $lieu,
        string $message = ''
    ): Convocation {
        if ($this->id === null) {
            throw new LogicException('L’autorité doit être enregistrée avant de convoquer.');
        }

        return new Convocation(
            null,
            $this->id,
            $objet,
            $message,
            $dateReunion,
            $lieu,
            $this->rolesConvoquables()
        );
    }

    public function permissions(): array
    {
        return array_merge(parent::permissions(), [
            'convoquer_reunion',
            'consulter_statistiques',
            'gerer_promotions',
            'messagerie_confidentielle_autorite',
            'envoyer_message_vocal',
        ]);
    }
}
